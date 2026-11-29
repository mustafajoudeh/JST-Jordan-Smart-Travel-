import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/activities.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const currencyFormat = new Intl.NumberFormat("en-JO", { style: "currency", currency: "JOD", minimumFractionDigits: 2, maximumFractionDigits: 2 });
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const statuses = { draft: "Draft", published: "Published", inactive: "Inactive" };

function initialize(root) {
    if (root.dataset.initialized === "true") return;
    root.dataset.initialized = "true";
    const rows = root.querySelector("[data-rows]");
    const template = root.querySelector("[data-row-template]");
    const tableWrap = root.querySelector("[data-table-wrap]");
    const stateElement = root.querySelector("[data-state]");
    const pagination = root.querySelector("[data-pagination]");
    const detailsDialog = root.querySelector("[data-details-dialog]");
    const statusDialog = root.querySelector("[data-status-dialog]");
    const state = { page: 1, perPage: 10, lastPage: 1, search: "", status: "all", destinationId: "", categoryId: "", sort: "created_at", direction: "desc", records: new Map(), activity: null, busy: false, abort: null, debounce: 0, detailRequest: 0, restoreFocus: null, returnToDetails: false };

    const text = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value ?? "—"; };
    const date = (value) => { if (!value) return "—"; const parsed = new Date(value); return Number.isNaN(parsed.getTime()) ? "—" : dateFormat.format(parsed); };
    const cost = (value) => value === null || value === undefined ? "Not specified" : currencyFormat.format(Number(value));
    const duration = (value) => value ? `${numberFormat.format(value)} min` : "Not specified";
    function formatTimeValue(value) {
        if (Array.isArray(value)) return value.map(formatTimeValue).filter(Boolean).join(" – ");
        if (value && typeof value === "object") return Object.entries(value).map(([key, item]) => `${key.replaceAll("_", " ")}: ${formatTimeValue(item)}`).filter((entry) => !entry.endsWith(": ")).join(" · ");
        return value === null || value === undefined || value === "" ? "" : String(value);
    }
    function formatAvailableTimes(value) {
        if (!Array.isArray(value) && (!value || typeof value !== "object")) return "Not specified";
        const formatted = formatTimeValue(value);
        return formatted || "Not specified";
    }
    function feedback(message, error = false) {
        const element = root.querySelector("[data-feedback]"); element.textContent = message; element.hidden = !message;
        element.classList.toggle("is-error", error); element.classList.toggle("is-success", !error && Boolean(message));
    }
    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren(); tableWrap.hidden = true; pagination.hidden = true; stateElement.hidden = false;
        text("[data-state-text]", message); root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error); stateElement.querySelector(".activities-spinner").hidden = error;
    }
    function render(records) {
        rows.replaceChildren(); state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = template.content.firstElementChild.cloneNode(true); row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = record.name || "Unnamed activity";
            row.querySelector("[data-description]").textContent = record.description || "";
            row.querySelector("[data-destination-name]").textContent = record.destination?.name || "—";
            row.querySelector("[data-category-name]").textContent = record.category?.name || "—";
            row.querySelector("[data-duration]").textContent = duration(record.duration_min);
            row.querySelector("[data-cost]").textContent = cost(record.estimated_cost);
            row.querySelector("[data-created]").textContent = date(record.created_at);
            const badge = row.querySelector("[data-status-badge]"); badge.textContent = statuses[record.status] || record.status || "Unknown";
            Object.keys(statuses).forEach((status) => badge.classList.toggle(`is-${status}`, record.status === status));
            rows.append(row);
        });
        stateElement.hidden = records.length > 0; stateElement.classList.remove("is-error"); stateElement.querySelector(".activities-spinner").hidden = true; tableWrap.hidden = records.length === 0;
    }
    function renderPagination(meta = {}) {
        const total = Number(meta.total || 0); state.page = Number(meta.current_page || 1); state.lastPage = Number(meta.last_page || 1);
        if (!total) { pagination.hidden = true; return; }
        text("[data-page-summary]", `Showing ${numberFormat.format(Number(meta.from || 0))}–${numberFormat.format(Number(meta.to || 0))} of ${numberFormat.format(total)}`);
        text("[data-page-label]", `Page ${state.page} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = state.page <= 1; root.querySelector("[data-next]").disabled = state.page >= state.lastPage; pagination.hidden = false;
    }
    function queryString() {
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), status: state.status, sort: state.sort, direction: state.direction });
        if (state.search) params.set("search", state.search);
        if (state.destinationId) params.set("destination_id", state.destinationId);
        if (state.categoryId) params.set("category_id", state.categoryId);
        return params.toString();
    }
    async function load() {
        state.abort?.abort(); const controller = new AbortController(); state.abort = controller; setListState("Loading activities…");
        try {
            const response = await apiRequest(`/admin/activities?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : []; render(records); renderPagination(response?.meta || {});
            if (!records.length) text("[data-state-text]", state.search || state.status !== "all" || state.destinationId || state.categoryId ? "No activities match these filters." : "No activities are available.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load activities.", { error: true, retry: true });
        } finally { if (state.abort === controller) state.abort = null; }
    }
    async function loadFilterOptions() {
        const sources = [
            { selector: "[data-destination]", path: "/destinations?per_page=50&sort=name&direction=asc" },
            { selector: "[data-category]", path: "/admin/categories?per_page=50&sort=name&direction=asc" },
        ];
        const results = await Promise.allSettled(sources.map((source) => apiRequest(source.path, { authenticated: true })));
        let failed = false;
        results.forEach((result, index) => {
            const select = root.querySelector(sources[index].selector);
            if (result.status === "rejected") { select.disabled = true; failed = true; return; }
            (Array.isArray(result.value?.data) ? result.value.data : []).forEach((record) => select.add(new Option(record.name || "Unnamed", String(record.id))));
        });
        if (failed) feedback("Some filters could not be loaded. Search and the available filters remain active.", true);
    }
    function clearDetails() {
        ["destination", "governorate", "destination-status", "category", "category-kind", "category-active", "status", "duration", "cost", "times", "source-type", "verified", "trip-items", "media", "created", "updated", "source-url", "description"].forEach((field) => text(`[data-detail-${field}]`, "—"));
    }
    async function showDetails(id) {
        state.restoreFocus = document.activeElement; state.activity = null; const requestId = ++state.detailRequest;
        root.querySelector("[data-open-status]").disabled = true; root.querySelector("[data-details-message]").hidden = true; clearDetails(); text("[data-detail-title]", "Loading activity…"); detailsDialog.showModal();
        try {
            const response = await apiRequest(`/admin/activities/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const activity = response?.data || response; state.activity = activity; text("[data-detail-title]", activity.name || "Activity details");
            text("[data-detail-destination]", activity.destination?.name); text("[data-detail-governorate]", activity.destination?.governorate?.name);
            text("[data-detail-destination-status]", statuses[activity.destination?.status] || activity.destination?.status);
            text("[data-detail-category]", activity.category?.name); text("[data-detail-category-kind]", activity.category?.kind); text("[data-detail-category-active]", activity.category ? activity.category.is_active ? "Active" : "Inactive" : "—");
            text("[data-detail-status]", statuses[activity.status] || activity.status); text("[data-detail-duration]", duration(activity.duration_min)); text("[data-detail-cost]", cost(activity.estimated_cost));
            text("[data-detail-times]", formatAvailableTimes(activity.available_times)); text("[data-detail-source-type]", activity.source?.type); text("[data-detail-source-url]", activity.source?.url || "No source URL");
            text("[data-detail-verified]", date(activity.source?.last_verified_at)); text("[data-detail-trip-items]", numberFormat.format(activity.related_counts?.trip_items || 0)); text("[data-detail-media]", numberFormat.format(activity.related_counts?.media || 0));
            text("[data-detail-created]", date(activity.created_at)); text("[data-detail-updated]", date(activity.updated_at)); text("[data-detail-description]", activity.description || "No description was supplied.");
            root.querySelector("[data-open-status]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            text("[data-detail-title]", "Activity details unavailable"); const message = root.querySelector("[data-details-message]"); message.textContent = error.message || "We could not load this activity."; message.hidden = false;
        }
    }
    function clearStatusError() {
        text("[data-status-error]", ""); root.querySelector("[data-status-target]").removeAttribute("aria-invalid");
        const message = root.querySelector("[data-status-message]"); message.textContent = ""; message.hidden = true;
    }
    function openStatus(activity, fromDetails = false) {
        state.restoreFocus = document.activeElement; state.activity = activity; state.returnToDetails = fromDetails; clearStatusError();
        text("[data-status-title]", `Update status · ${activity.name}`); text("[data-status-name]", activity.name); text("[data-status-current]", statuses[activity.status] || activity.status);
        root.querySelector("[data-status-target]").value = ""; statusDialog.showModal();
    }
    function close(dialog) { if (state.busy || !dialog.open) return; if (dialog === detailsDialog) state.detailRequest += 1; dialog.close(); state.restoreFocus?.focus?.(); }
    async function submitStatus(event) {
        event.preventDefault(); if (state.busy || !state.activity) return; clearStatusError();
        const target = root.querySelector("[data-status-target]").value; const button = root.querySelector("[data-confirm-status]");
        if (!target) { text("[data-status-error]", "Choose a supported status."); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); return; }
        const record = state.activity; const label = button.textContent; state.busy = true; button.disabled = true; button.setAttribute("aria-busy", "true"); button.textContent = "Saving…";
        try {
            const response = await apiRequest(`/admin/activities/${encodeURIComponent(record.id)}/status`, { method: "PATCH", body: { status: target }, authenticated: true });
            state.activity = response?.data || response; statusDialog.close(); feedback(`${record.name} status updated to ${(statuses[target] || target).toLowerCase()}.`); await load();
            if (state.returnToDetails) await showDetails(record.id); state.returnToDetails = false;
        } catch (error) {
            if (error.status === 422 && error.errors?.status) { text("[data-status-error]", Array.isArray(error.errors.status) ? error.errors.status[0] : String(error.errors.status)); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); }
            else { const message = root.querySelector("[data-status-message]"); message.textContent = error.message || "We could not update activity status."; message.hidden = false; }
        } finally { state.busy = false; button.disabled = false; button.removeAttribute("aria-busy"); button.textContent = label; }
    }
    root.addEventListener("click", (event) => {
        const button = event.target.closest("button"); if (!button) return;
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close-details]")) close(detailsDialog); if (button.matches("[data-close-status]")) close(statusDialog);
        if (button.matches("[data-open-status]") && state.activity) { detailsDialog.close(); openStatus(state.activity, true); }
        if (button.matches("[data-sort]")) { const sort = button.dataset.sort; state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc"; state.sort = sort; state.page = 1; load(); }
        if (button.matches("[data-view], [data-update-status]")) { const record = state.records.get(button.closest("tr[data-record-id]")?.dataset.recordId); if (!record) return; if (button.matches("[data-view]")) showDetails(record.id); else openStatus(record); }
    });
    root.querySelector("[data-status-form]").addEventListener("submit", submitStatus);
    root.querySelector("[data-status-target]").addEventListener("change", clearStatusError);
    root.querySelectorAll("dialog").forEach((dialog) => { dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); }); dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); }); });
    root.querySelector("[data-search]").addEventListener("input", (event) => { window.clearTimeout(state.debounce); state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-destination]").addEventListener("change", (event) => { state.destinationId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-category]").addEventListener("change", (event) => { state.categoryId = event.target.value; state.page = 1; load(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });
    function revealDashboard() { document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden"); }
    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then(async (response) => {
        const user = response?.data || response;
        if (user.role !== "system_admin") { window.location.assign(user.role === "provider" ? "/workspace" : "/admin/dashboard"); return; }
        const name = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.name || user.email || "JST Admin";
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = "System administrator"; });
        const workspace = document.querySelector("[data-workspace-label]"); if (workspace) workspace.textContent = "System administration";
        revealDashboard(); await loadFilterOptions(); return load();
    }).catch((error) => { setListState(error.message || "We could not confirm your JST account.", { error: true, retry: true }); revealDashboard(); });
}

export function initActivities() { const root = document.querySelector("[data-activities-page]"); if (root) initialize(root); }

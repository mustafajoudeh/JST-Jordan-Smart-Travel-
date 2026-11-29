import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/experiences.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const statuses = { pending: "Pending", approved: "Approved", rejected: "Rejected", hidden: "Hidden" };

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
    const state = { page: 1, perPage: 10, lastPage: 1, search: "", status: "all", destinationId: "", sort: "created_at", direction: "desc", records: new Map(), experience: null, busy: false, abort: null, debounce: 0, detailRequest: 0, restoreFocus: null, returnToDetails: false };

    const text = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value ?? "—"; };
    const date = (value) => {
        if (!value) return "—";
        const parsed = new Date(value);
        return Number.isNaN(parsed.getTime()) ? "—" : dateFormat.format(parsed);
    };
    function feedback(message, error = false) {
        const element = root.querySelector("[data-feedback]"); element.textContent = message; element.hidden = !message;
        element.classList.toggle("is-error", error); element.classList.toggle("is-success", !error && Boolean(message));
    }
    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren(); tableWrap.hidden = true; pagination.hidden = true; stateElement.hidden = false;
        text("[data-state-text]", message); root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error); stateElement.querySelector(".experiences-spinner").hidden = error;
    }
    function render(records) {
        rows.replaceChildren(); state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = template.content.firstElementChild.cloneNode(true); row.dataset.recordId = String(record.id);
            row.querySelector("[data-title]").textContent = record.title || "Untitled experience";
            row.querySelector("[data-excerpt]").textContent = record.body || "";
            row.querySelector("[data-destination-name]").textContent = record.destination?.name || "—";
            row.querySelector("[data-rating]").textContent = `${numberFormat.format(record.rating || 0)} / 5`;
            row.querySelector("[data-created]").textContent = date(record.created_at);
            const badge = row.querySelector("[data-status-badge]"); badge.textContent = statuses[record.status] || record.status || "Unknown";
            Object.keys(statuses).forEach((status) => badge.classList.toggle(`is-${status}`, record.status === status));
            rows.append(row);
        });
        stateElement.hidden = records.length > 0; stateElement.classList.remove("is-error"); stateElement.querySelector(".experiences-spinner").hidden = true; tableWrap.hidden = records.length === 0;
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
        return params.toString();
    }
    async function load() {
        state.abort?.abort(); const controller = new AbortController(); state.abort = controller; setListState("Loading experiences…");
        try {
            const response = await apiRequest(`/admin/experiences?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : []; render(records); renderPagination(response?.meta || {});
            if (!records.length) text("[data-state-text]", state.search || state.status !== "all" || state.destinationId ? "No experiences match these filters." : "No experiences have been submitted.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load experiences.", { error: true, retry: true });
        } finally { if (state.abort === controller) state.abort = null; }
    }
    async function loadFilterOptions() {
        const select = root.querySelector("[data-destination]");
        try {
            const response = await apiRequest("/destinations?per_page=50&sort=name&direction=asc", { authenticated: true });
            (Array.isArray(response?.data) ? response.data : []).forEach((destination) => select.add(new Option(destination.name || "Unnamed", String(destination.id))));
        } catch {
            select.disabled = true; feedback("The destination filter could not be loaded. Search and status filtering remain available.", true);
        }
    }
    function clearDetails() {
        ["destination", "governorate", "rating", "status", "created", "updated", "favorites", "media", "social", "tags", "body"].forEach((field) => text(`[data-detail-${field}]`, "—"));
    }
    async function showDetails(id) {
        state.restoreFocus = document.activeElement; state.experience = null; const requestId = ++state.detailRequest;
        root.querySelector("[data-open-status]").disabled = true; root.querySelector("[data-details-message]").hidden = true; clearDetails(); text("[data-detail-title]", "Loading experience…"); detailsDialog.showModal();
        try {
            const response = await apiRequest(`/admin/experiences/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const experience = response?.data || response; state.experience = experience; text("[data-detail-title]", experience.title || "Experience details");
            text("[data-detail-destination]", experience.destination?.name); text("[data-detail-governorate]", experience.destination?.governorate?.name);
            text("[data-detail-rating]", `${numberFormat.format(experience.rating || 0)} / 5`); text("[data-detail-status]", statuses[experience.status] || experience.status);
            text("[data-detail-created]", date(experience.created_at)); text("[data-detail-updated]", date(experience.updated_at));
            text("[data-detail-favorites]", numberFormat.format(experience.related_counts?.favorites || 0)); text("[data-detail-media]", numberFormat.format(experience.related_counts?.media || 0));
            text("[data-detail-social]", experience.social_url || "No social link provided"); text("[data-detail-tags]", Array.isArray(experience.tags) && experience.tags.length ? experience.tags.join(" · ") : "No tags");
            text("[data-detail-body]", experience.body || "No story was supplied."); root.querySelector("[data-open-status]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            text("[data-detail-title]", "Experience details unavailable"); const message = root.querySelector("[data-details-message]"); message.textContent = error.message || "We could not load this experience."; message.hidden = false;
        }
    }
    function clearStatusError() {
        text("[data-status-error]", ""); root.querySelector("[data-status-target]").removeAttribute("aria-invalid");
        const message = root.querySelector("[data-status-message]"); message.textContent = ""; message.hidden = true;
    }
    function openStatus(experience, fromDetails = false) {
        state.restoreFocus = document.activeElement; state.experience = experience; state.returnToDetails = fromDetails; clearStatusError();
        text("[data-status-title]", `Update status · ${experience.title}`); text("[data-status-name]", experience.title); text("[data-status-current]", statuses[experience.status] || experience.status);
        root.querySelector("[data-status-target]").value = "";
        statusDialog.showModal();
    }
    function close(dialog) { if (state.busy || !dialog.open) return; if (dialog === detailsDialog) state.detailRequest += 1; dialog.close(); state.restoreFocus?.focus?.(); }
    async function submitStatus(event) {
        event.preventDefault(); if (state.busy || !state.experience) return; clearStatusError();
        const target = root.querySelector("[data-status-target]").value; const button = root.querySelector("[data-confirm-status]");
        if (!target) { text("[data-status-error]", "Choose a supported status."); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); return; }
        const record = state.experience; const label = button.textContent; state.busy = true; button.disabled = true; button.setAttribute("aria-busy", "true"); button.textContent = "Saving…";
        try {
            const response = await apiRequest(`/admin/experiences/${encodeURIComponent(record.id)}/status`, { method: "PATCH", body: { status: target }, authenticated: true });
            state.experience = response?.data || response; statusDialog.close(); feedback(`${record.title} status updated to ${(statuses[target] || target).toLowerCase()}.`); await load();
            if (state.returnToDetails) await showDetails(record.id); state.returnToDetails = false;
        } catch (error) {
            if (error.status === 422 && error.errors?.status) { text("[data-status-error]", Array.isArray(error.errors.status) ? error.errors.status[0] : String(error.errors.status)); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); }
            else { const message = root.querySelector("[data-status-message]"); message.textContent = error.message || "We could not update experience status."; message.hidden = false; }
        } finally { state.busy = false; button.disabled = false; button.removeAttribute("aria-busy"); button.textContent = label; }
    }
    root.addEventListener("click", (event) => {
        const button = event.target.closest("button"); if (!button) return;
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close-details]")) close(detailsDialog); if (button.matches("[data-close-status]")) close(statusDialog);
        if (button.matches("[data-open-status]") && state.experience) { detailsDialog.close(); openStatus(state.experience, true); }
        if (button.matches("[data-sort]")) { const sort = button.dataset.sort; state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc"; state.sort = sort; state.page = 1; load(); }
        if (button.matches("[data-view], [data-update-status]")) { const record = state.records.get(button.closest("tr[data-record-id]")?.dataset.recordId); if (!record) return; if (button.matches("[data-view]")) showDetails(record.id); else openStatus(record); }
    });
    root.querySelector("[data-status-form]").addEventListener("submit", submitStatus);
    root.querySelector("[data-status-target]").addEventListener("change", clearStatusError);
    root.querySelectorAll("dialog").forEach((dialog) => { dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); }); dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); }); });
    root.querySelector("[data-search]").addEventListener("input", (event) => { window.clearTimeout(state.debounce); state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-destination]").addEventListener("change", (event) => { state.destinationId = event.target.value; state.page = 1; load(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });
    function revealDashboard() { document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden"); }
    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then(async (response) => {
        const user = response?.data || response;
        if (!new Set(["system_admin", "content_admin"]).has(user.role)) { window.location.assign(user.role === "provider" ? "/workspace" : "/"); return; }
        const name = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.name || user.email || "JST Admin";
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = user.role === "content_admin" ? "Content administrator" : "System administrator"; });
        const workspace = document.querySelector("[data-workspace-label]"); if (workspace) workspace.textContent = user.role === "content_admin" ? "Content administration" : "System administration";
        revealDashboard(); await loadFilterOptions(); return load();
    }).catch((error) => { setListState(error.message || "We could not confirm your JST account.", { error: true, retry: true }); revealDashboard(); });
}

export function initExperiences() { const root = document.querySelector("[data-experiences-page]"); if (root) initialize(root); }

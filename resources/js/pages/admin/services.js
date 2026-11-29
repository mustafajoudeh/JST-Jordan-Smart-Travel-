import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/services.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const statuses = { pending: "Pending", approved: "Approved", rejected: "Rejected", inactive: "Inactive" };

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
    const state = { page: 1, perPage: 10, lastPage: 1, search: "", status: "all", providerId: "", destinationId: "", categoryId: "", sort: "created_at", direction: "desc", records: new Map(), service: null, busy: false, abort: null, debounce: 0, detailRequest: 0, restoreFocus: null, returnToDetails: false };

    const text = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value ?? "—"; };
    const date = (value) => { if (!value) return "—"; const parsed = new Date(value); return Number.isNaN(parsed.getTime()) ? "—" : dateFormat.format(parsed); };
    const price = (record) => record.price === null || record.price === undefined ? "No charge" : `${numberFormat.format(Number(record.price))} ${record.currency || ""} ${record.price_unit === "per_group" ? "per group" : "per person"}`.trim();
    function feedback(message, error = false) {
        const element = root.querySelector("[data-feedback]"); element.textContent = message; element.hidden = !message;
        element.classList.toggle("is-error", error); element.classList.toggle("is-success", !error && Boolean(message));
    }
    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren(); tableWrap.hidden = true; pagination.hidden = true; stateElement.hidden = false;
        text("[data-state-text]", message); root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error); stateElement.querySelector(".services-spinner").hidden = error;
    }
    function render(records) {
        rows.replaceChildren(); state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = template.content.firstElementChild.cloneNode(true); row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = record.name || "Unnamed service";
            row.querySelector("[data-description]").textContent = record.description || "";
            row.querySelector("[data-provider]").textContent = record.provider?.name || "—";
            row.querySelector("[data-destination]").textContent = record.destination?.name || "No destination";
            row.querySelector("[data-category]").textContent = record.category?.name || "—";
            row.querySelector("[data-price]").textContent = price(record);
            row.querySelector("[data-bookings]").textContent = numberFormat.format(record.related_counts?.bookings || 0);
            row.querySelector("[data-created]").textContent = date(record.created_at);
            const badge = row.querySelector("[data-status-badge]"); badge.textContent = statuses[record.status] || record.status || "Unknown";
            Object.keys(statuses).forEach((status) => badge.classList.toggle(`is-${status}`, record.status === status));
            rows.append(row);
        });
        stateElement.hidden = records.length > 0; stateElement.classList.remove("is-error"); stateElement.querySelector(".services-spinner").hidden = true; tableWrap.hidden = records.length === 0;
    }
    function renderPagination(meta = {}) {
        const total = Number(meta.total || 0); state.page = Number(meta.current_page || 1); state.lastPage = Number(meta.last_page || 1);
        if (!total) { pagination.hidden = true; return; }
        text("[data-page-summary]", `Showing ${numberFormat.format(Number(meta.from || 0))}–${numberFormat.format(Number(meta.to || 0))} of ${numberFormat.format(total)}`);
        text("[data-page-label]", `Page ${state.page} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = state.page <= 1; root.querySelector("[data-next]").disabled = state.page >= state.lastPage; pagination.hidden = false;
    }
    async function load() {
        state.abort?.abort(); const controller = new AbortController(); state.abort = controller; setListState("Loading services…");
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), status: state.status, sort: state.sort, direction: state.direction });
        if (state.search) params.set("search", state.search);
        if (state.providerId) params.set("provider_id", state.providerId);
        if (state.destinationId) params.set("destination_id", state.destinationId);
        if (state.categoryId) params.set("category_id", state.categoryId);
        try {
            const response = await apiRequest(`/admin/services?${params}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : []; render(records); renderPagination(response?.meta || {});
            if (!records.length) text("[data-state-text]", state.search || state.status !== "all" || state.providerId || state.destinationId || state.categoryId ? "No services match these filters." : "No services are available.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load services.", { error: true, retry: true });
        } finally { if (state.abort === controller) state.abort = null; }
    }
    function clearDetails() {
        ["provider", "verification", "business", "destination", "category", "status", "price", "duration", "booking", "participants", "capacity", "created", "bookings", "favorites", "trips", "description"].forEach((field) => text(`[data-detail-${field}]`, "—"));
    }
    async function showDetails(id) {
        state.restoreFocus = document.activeElement; state.service = null; const requestId = ++state.detailRequest;
        root.querySelector("[data-open-status]").disabled = true; root.querySelector("[data-details-message]").hidden = true; clearDetails(); text("[data-detail-title]", "Loading service…"); detailsDialog.showModal();
        try {
            const response = await apiRequest(`/admin/services/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const service = response?.data || response; state.service = service; text("[data-detail-title]", service.name || "Service details");
            text("[data-detail-provider]", service.provider?.name); text("[data-detail-verification]", service.provider?.verification_status); text("[data-detail-business]", service.provider?.business_status);
            text("[data-detail-destination]", service.destination?.name || "No destination"); text("[data-detail-category]", service.category?.name);
            text("[data-detail-status]", statuses[service.status] || service.status); text("[data-detail-price]", price(service)); text("[data-detail-duration]", service.duration_min ? `${numberFormat.format(service.duration_min)} minutes` : "Not specified");
            text("[data-detail-booking]", service.booking_enabled ? "Enabled" : "Disabled"); text("[data-detail-participants]", service.max_participants ?? "Not specified"); text("[data-detail-capacity]", service.daily_capacity ?? "Not specified");
            text("[data-detail-created]", date(service.created_at)); text("[data-detail-bookings]", numberFormat.format(service.related_counts?.bookings || 0)); text("[data-detail-favorites]", numberFormat.format(service.related_counts?.favorites || 0)); text("[data-detail-trips]", numberFormat.format(service.related_counts?.trip_items || 0)); text("[data-detail-description]", service.description || "No description was supplied.");
            root.querySelector("[data-open-status]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            text("[data-detail-title]", "Service details unavailable"); const message = root.querySelector("[data-details-message]"); message.textContent = error.message || "We could not load this service."; message.hidden = false;
        }
    }
    function openStatus(service, fromDetails = false) {
        state.restoreFocus = document.activeElement; state.service = service; state.returnToDetails = fromDetails;
        text("[data-status-title]", `Update status · ${service.name}`); text("[data-status-name]", service.name); text("[data-status-current]", statuses[service.status] || service.status);
        const select = root.querySelector("[data-status-target]"); select.value = ""; select.disabled = false; select.removeAttribute("aria-invalid"); text("[data-status-error]", "");
        const message = root.querySelector("[data-status-message]"); message.textContent = ""; message.hidden = true; statusDialog.showModal();
    }
    async function loadFilterOptions() {
        const sources = [
            { selector: "[data-provider-filter]", path: "/admin/providers?per_page=50&sort=display_name&direction=asc", label: (record) => record.display_name },
            { selector: "[data-destination-filter]", path: "/destinations?per_page=50&sort=name&direction=asc", label: (record) => record.name },
            { selector: "[data-category-filter]", path: "/admin/categories?per_page=50&sort=name&direction=asc", label: (record) => record.name },
        ];
        const results = await Promise.allSettled(sources.map((source) => apiRequest(source.path, { authenticated: true })));
        let failed = false;
        results.forEach((result, index) => {
            const source = sources[index]; const select = root.querySelector(source.selector);
            if (result.status === "rejected") { select.disabled = true; failed = true; return; }
            (Array.isArray(result.value?.data) ? result.value.data : []).forEach((record) => {
                select.add(new Option(source.label(record) || "Unnamed", String(record.id)));
            });
        });
        if (failed) feedback("Some filters could not be loaded. Search and the available filters still work.", true);
    }
    function close(dialog) { if (state.busy || !dialog.open) return; if (dialog === detailsDialog) state.detailRequest += 1; dialog.close(); state.restoreFocus?.focus?.(); }
    async function submitStatus(event) {
        event.preventDefault(); if (state.busy || !state.service) return;
        const service = state.service; const target = root.querySelector("[data-status-target]").value; const button = root.querySelector("[data-confirm-status]"); const label = button.textContent;
        state.busy = true; button.disabled = true; button.setAttribute("aria-busy", "true"); button.textContent = "Saving…"; text("[data-status-error]", "");
        const message = root.querySelector("[data-status-message]"); message.textContent = ""; message.hidden = true;
        try {
            const response = await apiRequest(`/admin/services/${encodeURIComponent(service.id)}/status`, { method: "PATCH", body: { status: target }, authenticated: true });
            state.service = response?.data || response; statusDialog.close(); feedback(`${service.name} status updated to ${(statuses[target] || target).toLowerCase()}.`); await load();
            if (state.returnToDetails) await showDetails(service.id); state.returnToDetails = false;
        } catch (error) {
            if (error.status === 422 && error.errors?.status) { text("[data-status-error]", Array.isArray(error.errors.status) ? error.errors.status[0] : String(error.errors.status)); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); }
            else { message.textContent = error.message || "We could not update service status."; message.hidden = false; }
        } finally { state.busy = false; button.disabled = false; button.removeAttribute("aria-busy"); button.textContent = label; }
    }
    root.addEventListener("click", (event) => {
        const button = event.target.closest("button"); if (!button) return;
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close-details]")) close(detailsDialog); if (button.matches("[data-close-status]")) close(statusDialog);
        if (button.matches("[data-open-status]") && state.service) { detailsDialog.close(); openStatus(state.service, true); }
        if (button.matches("[data-sort]")) { const sort = button.dataset.sort; state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc"; state.sort = sort; state.page = 1; load(); }
        if (button.matches("[data-view], [data-update-status]")) { const record = state.records.get(button.closest("tr[data-record-id]")?.dataset.recordId); if (!record) return; if (button.matches("[data-view]")) showDetails(record.id); else openStatus(record); }
    });
    root.querySelector("[data-status-form]").addEventListener("submit", submitStatus);
    root.querySelector("[data-status-target]").addEventListener("change", () => { text("[data-status-error]", ""); root.querySelector("[data-status-target]").removeAttribute("aria-invalid"); });
    root.querySelectorAll("dialog").forEach((dialog) => { dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); }); dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); }); });
    root.querySelector("[data-search]").addEventListener("input", (event) => { window.clearTimeout(state.debounce); state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-provider-filter]").addEventListener("change", (event) => { state.providerId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-destination-filter]").addEventListener("change", (event) => { state.destinationId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-category-filter]").addEventListener("change", (event) => { state.categoryId = event.target.value; state.page = 1; load(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });
    function revealDashboard() { document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden"); }
    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then(async (response) => {
        const user = response?.data || response;
        if (user.role !== "system_admin") { window.location.assign(user.role === "provider" ? "/workspace" : "/admin/dashboard"); return; }
        text("[data-user-name]", user.name || "System administrator"); text("[data-user-role]", "System administrator"); revealDashboard(); await loadFilterOptions(); return load();
    }).catch((error) => { if (error.status !== 401) { setListState(error.message || "We could not verify your access.", { error: true, retry: false }); revealDashboard(); } });
}

export function initServices() { const root = document.querySelector("[data-services-page]"); if (root) initialize(root); }

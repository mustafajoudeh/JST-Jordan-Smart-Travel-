import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/events.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const statuses = { draft: "Draft", published: "Published", inactive: "Inactive" };
const eventTypes = { cultural: "Cultural", festival: "Festival", exhibition: "Exhibition", food_art: "Food & art", sports_entertainment: "Sports & entertainment", national: "National" };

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
    const state = { page: 1, perPage: 10, lastPage: 1, search: "", status: "all", eventType: "all", governorateId: "", destinationId: "", dateFrom: "", dateTo: "", sort: "start_date", direction: "asc", records: new Map(), event: null, busy: false, abort: null, debounce: 0, detailRequest: 0, restoreFocus: null, returnToDetails: false };

    const text = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value ?? "—"; };
    const date = (value) => {
        if (!value) return "—";
        const parsed = new Date(`${value}T12:00:00+03:00`);
        return Number.isNaN(parsed.getTime()) ? "—" : dateFormat.format(parsed);
    };
    const dateRange = (record) => {
        if (!record.start_date) return "—";
        if (!record.end_date || record.start_date === record.end_date) return date(record.start_date);
        return `${date(record.start_date)} – ${date(record.end_date)}`;
    };
    const time = (value) => {
        if (!value) return "—";
        const parts = /^(\d{2}):(\d{2})/.exec(value);
        if (!parts) return "—";
        const localTime = new Date(Date.UTC(2000, 0, 1, Number(parts[1]), Number(parts[2])));
        return new Intl.DateTimeFormat("en-JO", { hour: "numeric", minute: "2-digit", timeZone: "UTC" }).format(localTime);
    };

    function feedback(message, error = false) {
        const element = root.querySelector("[data-feedback]"); element.textContent = message; element.hidden = !message;
        element.classList.toggle("is-error", error); element.classList.toggle("is-success", !error && Boolean(message));
    }
    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren(); tableWrap.hidden = true; pagination.hidden = true; stateElement.hidden = false;
        text("[data-state-text]", message); root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error); stateElement.querySelector(".events-spinner").hidden = error;
    }
    function render(records) {
        rows.replaceChildren(); state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = template.content.firstElementChild.cloneNode(true); row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = record.name || "Untitled event";
            row.querySelector("[data-description]").textContent = record.description || "";
            row.querySelector("[data-destination]").textContent = record.destination?.name || record.venue_name || "Venue not specified";
            row.querySelector("[data-governorate]").textContent = record.governorate?.name || "—";
            row.querySelector("[data-type]").textContent = eventTypes[record.event_type] || record.event_type || "—";
            row.querySelector("[data-dates]").textContent = dateRange(record);
            row.querySelector("[data-created]").textContent = date(record.created_at?.slice(0, 10));
            const badge = row.querySelector("[data-status-badge]"); badge.textContent = statuses[record.status] || record.status || "Unknown";
            Object.keys(statuses).forEach((status) => badge.classList.toggle(`is-${status}`, record.status === status));
            rows.append(row);
        });
        stateElement.hidden = records.length > 0; stateElement.classList.remove("is-error"); stateElement.querySelector(".events-spinner").hidden = true; tableWrap.hidden = records.length === 0;
    }
    function renderPagination(meta = {}) {
        const total = Number(meta.total || 0); state.page = Number(meta.current_page || 1); state.lastPage = Number(meta.last_page || 1);
        if (!total) { pagination.hidden = true; return; }
        text("[data-page-summary]", `Showing ${numberFormat.format(Number(meta.from || 0))}–${numberFormat.format(Number(meta.to || 0))} of ${numberFormat.format(total)}`);
        text("[data-page-label]", `Page ${state.page} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = state.page <= 1; root.querySelector("[data-next]").disabled = state.page >= state.lastPage; pagination.hidden = false;
    }
    function queryString() {
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), status: state.status, event_type: state.eventType, sort: state.sort, direction: state.direction });
        if (state.search) params.set("search", state.search);
        if (state.governorateId) params.set("governorate_id", state.governorateId);
        if (state.destinationId) params.set("destination_id", state.destinationId);
        if (state.dateFrom) params.set("date_from", state.dateFrom);
        if (state.dateTo) params.set("date_to", state.dateTo);
        return params.toString();
    }
    async function load() {
        state.abort?.abort(); const controller = new AbortController(); state.abort = controller; setListState("Loading events…");
        try {
            const response = await apiRequest(`/admin/events?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : []; render(records); renderPagination(response?.meta || {});
            if (!records.length) text("[data-state-text]", state.search || state.status !== "all" || state.eventType !== "all" || state.governorateId || state.destinationId || state.dateFrom || state.dateTo ? "No events match these filters." : "No events are available.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load events.", { error: true, retry: true });
        } finally { if (state.abort === controller) state.abort = null; }
    }
    async function loadFilterOptions() {
        const sources = [
            { selector: "[data-governorate]", path: "/admin/governorates?per_page=50&sort=name&direction=asc" },
            { selector: "[data-destination]", path: "/destinations?per_page=50&sort=name&direction=asc" },
        ];
        const results = await Promise.allSettled(sources.map((source) => apiRequest(source.path, { authenticated: true })));
        let failed = false;
        results.forEach((result, index) => {
            const select = root.querySelector(sources[index].selector);
            if (result.status === "rejected") { select.disabled = true; failed = true; return; }
            (Array.isArray(result.value?.data) ? result.value.data : []).forEach((record) => select.add(new Option(record.name || "Unnamed", String(record.id))));
        });
        if (failed) feedback("Some location filters could not be loaded. Other event filters remain available.", true);
    }
    function clearDetails() {
        ["type", "status", "dates", "times", "destination", "governorate", "venue", "coordinates", "source-type", "verified", "trip-items", "media", "created", "updated", "source-url", "description"].forEach((field) => text(`[data-detail-${field}]`, "—"));
    }
    async function showDetails(id) {
        state.restoreFocus = document.activeElement; state.event = null; const requestId = ++state.detailRequest;
        root.querySelector("[data-open-status]").disabled = true; root.querySelector("[data-details-message]").hidden = true; clearDetails(); text("[data-detail-title]", "Loading event…"); detailsDialog.showModal();
        try {
            const response = await apiRequest(`/admin/events/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const event = response?.data || response; state.event = event; text("[data-detail-title]", event.name || "Event details");
            text("[data-detail-type]", eventTypes[event.event_type] || event.event_type); text("[data-detail-status]", statuses[event.status] || event.status);
            text("[data-detail-dates]", dateRange(event)); text("[data-detail-times]", event.start_time || event.end_time ? `${time(event.start_time)} – ${time(event.end_time)}` : "Not specified");
            text("[data-detail-destination]", event.destination?.name || "No associated destination"); text("[data-detail-governorate]", event.governorate?.name);
            text("[data-detail-venue]", event.venue_name || "Not specified");
            const location = event.location || {}; text("[data-detail-coordinates]", location.latitude === null || location.latitude === undefined || location.longitude === null || location.longitude === undefined ? "—" : `${location.latitude}, ${location.longitude}`);
            text("[data-detail-source-type]", event.source?.type); text("[data-detail-source-url]", event.source?.url || "No source URL"); text("[data-detail-verified]", date(event.source?.last_verified_at));
            text("[data-detail-trip-items]", numberFormat.format(event.related_counts?.trip_items || 0)); text("[data-detail-media]", numberFormat.format(event.related_counts?.media || 0));
            text("[data-detail-created]", date(event.created_at?.slice(0, 10))); text("[data-detail-updated]", date(event.updated_at?.slice(0, 10))); text("[data-detail-description]", event.description || "No description was supplied.");
            root.querySelector("[data-open-status]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            text("[data-detail-title]", "Event details unavailable"); const message = root.querySelector("[data-details-message]"); message.textContent = error.message || "We could not load this event."; message.hidden = false;
        }
    }
    function clearStatusError() {
        text("[data-status-error]", ""); root.querySelector("[data-status-target]").removeAttribute("aria-invalid");
        const message = root.querySelector("[data-status-message]"); message.textContent = ""; message.hidden = true;
    }
    function openStatus(event, fromDetails = false) {
        state.restoreFocus = document.activeElement; state.event = event; state.returnToDetails = fromDetails; clearStatusError();
        text("[data-status-title]", `Update status · ${event.name}`); text("[data-status-name]", event.name); text("[data-status-current]", statuses[event.status] || event.status);
        const select = root.querySelector("[data-status-target]"); const publishOption = select.querySelector('option[value="published"]');
        const canPublish = event.publication_ready ?? (Boolean(event.source?.url) && Boolean(event.destination?.id || event.venue_name));
        publishOption.disabled = !canPublish; publishOption.hidden = !canPublish;
        select.value = event.status === "published" ? "inactive" : event.status === "inactive" ? "published" : "";
        if (!canPublish && select.value === "published") select.value = "";
        text("[data-status-impact]", canPublish
            ? "Publishing makes this event visible in traveler-facing discovery. Draft and inactive statuses keep it out of public listings."
            : "To publish, this event needs a source URL and either an associated destination or a venue. Other supported statuses remain available.");
        statusDialog.showModal();
    }
    function close(dialog) { if (state.busy || !dialog.open) return; if (dialog === detailsDialog) state.detailRequest += 1; dialog.close(); state.restoreFocus?.focus?.(); }
    async function submitStatus(event) {
        event.preventDefault(); if (state.busy || !state.event) return; clearStatusError();
        const target = root.querySelector("[data-status-target]").value; const button = root.querySelector("[data-confirm-status]");
        if (!target) { text("[data-status-error]", "Choose a supported status."); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); return; }
        const record = state.event; const label = button.textContent; state.busy = true; button.disabled = true; button.setAttribute("aria-busy", "true"); button.textContent = "Saving…";
        try {
            const response = await apiRequest(`/admin/events/${encodeURIComponent(record.id)}/status`, { method: "PATCH", body: { status: target }, authenticated: true });
            state.event = response?.data || response; statusDialog.close(); feedback(`${record.name} status updated to ${(statuses[target] || target).toLowerCase()}.`); await load();
            if (state.returnToDetails) await showDetails(record.id); state.returnToDetails = false;
        } catch (error) {
            if (error.status === 422 && error.errors?.status) { text("[data-status-error]", Array.isArray(error.errors.status) ? error.errors.status[0] : String(error.errors.status)); root.querySelector("[data-status-target]").setAttribute("aria-invalid", "true"); }
            else { const message = root.querySelector("[data-status-message]"); message.textContent = error.message || "We could not update this event status."; message.hidden = false; }
        } finally { state.busy = false; button.disabled = false; button.removeAttribute("aria-busy"); button.textContent = label; }
    }
    root.addEventListener("click", (event) => {
        const button = event.target.closest("button"); if (!button) return;
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close-details]")) close(detailsDialog); if (button.matches("[data-close-status]")) close(statusDialog);
        if (button.matches("[data-open-status]") && state.event) { detailsDialog.close(); openStatus(state.event, true); }
        if (button.matches("[data-sort]")) { const sort = button.dataset.sort; state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc"; state.sort = sort; state.page = 1; load(); }
        if (button.matches("[data-view], [data-update-status]")) { const record = state.records.get(button.closest("tr[data-record-id]")?.dataset.recordId); if (!record) return; if (button.matches("[data-view]")) showDetails(record.id); else openStatus(record); }
    });
    root.querySelector("[data-status-form]").addEventListener("submit", submitStatus);
    root.querySelector("[data-status-target]").addEventListener("change", clearStatusError);
    root.querySelectorAll("dialog").forEach((dialog) => { dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); }); dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); }); });
    root.querySelector("[data-search]").addEventListener("input", (event) => { window.clearTimeout(state.debounce); state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-event-type]").addEventListener("change", (event) => { state.eventType = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-governorate]").addEventListener("change", (event) => { state.governorateId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-destination]").addEventListener("change", (event) => { state.destinationId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-date-from]").addEventListener("change", (event) => { state.dateFrom = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-date-to]").addEventListener("change", (event) => { state.dateTo = event.target.value; state.page = 1; load(); });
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

export function initEvents() { const root = document.querySelector("[data-events-page]"); if (root) initialize(root); }

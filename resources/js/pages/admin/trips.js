import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/trips.css";

const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const statuses = { draft: "Draft", saved: "Saved" };

function initialize(root) {
    if (root.dataset.initialized === "true") return;
    root.dataset.initialized = "true";
    const rows = root.querySelector("[data-rows]");
    const template = root.querySelector("[data-row-template]");
    const table = root.querySelector("[data-table-wrap]");
    const stateElement = root.querySelector("[data-state]");
    const pagination = root.querySelector("[data-pagination]");
    const dialog = root.querySelector("[data-details-dialog]");
    const state = { page: 1, lastPage: 1, search: "", status: "all", from: "", to: "", busy: false, timer: 0, abort: null, restoreFocus: null };
    const text = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value || "—"; };
    const date = (value) => { if (!value) return "—"; const parsed = new Date(`${value}${value.length === 10 ? "T12:00:00" : ""}`); return Number.isNaN(parsed.getTime()) ? "—" : dateFormat.format(parsed); };
    const feedback = (message, error = false) => { const element = root.querySelector("[data-feedback]"); element.textContent = message; element.hidden = !message; element.classList.toggle("is-error", error); element.classList.toggle("is-success", !error && Boolean(message)); };
    function showState(message, { error = false, retry = false } = {}) { rows.replaceChildren(); table.hidden = true; pagination.hidden = true; stateElement.hidden = false; text("[data-state-text]", message); root.querySelector("[data-retry]").hidden = !retry; stateElement.classList.toggle("is-error", error); stateElement.querySelector(".trip-admin-spinner").hidden = error; }
    function renderPagination(meta = {}) { const total = Number(meta.total || 0); const current = Number(meta.current_page || 1); state.lastPage = Math.max(1, Number(meta.last_page || 1)); text("[data-page-summary]", `${total.toLocaleString("en-JO")} trips`); text("[data-page-label]", `Page ${current} of ${state.lastPage}`); root.querySelector("[data-previous]").disabled = current <= 1; root.querySelector("[data-next]").disabled = current >= state.lastPage; pagination.hidden = false; }
    function render(records, meta) {
        rows.replaceChildren();
        records.forEach((trip) => {
            const row = template.content.firstElementChild.cloneNode(true);
            row.dataset.id = String(trip.id);
            row.querySelector("[data-title]").textContent = trip.title || "Untitled trip";
            row.querySelector("[data-starting-point]").textContent = trip.starting_point || "";
            row.querySelector("[data-traveler]").textContent = trip.traveler?.name || "Unknown traveler";
            row.querySelector("[data-email]").textContent = trip.traveler?.email || "";
            row.querySelector("[data-dates]").textContent = `${date(trip.start_date)} – ${date(trip.end_date)}`;
            row.querySelector("[data-travelers]").textContent = Number(trip.travelers_count || 1).toLocaleString("en-JO");
            row.querySelector("[data-count]").textContent = Number(trip.itinerary_items_count || 0).toLocaleString("en-JO");
            const badge = row.querySelector("[data-status]"); badge.textContent = statuses[trip.status] || trip.status || "Unknown"; badge.classList.toggle("is-saved", trip.status === "saved");
            rows.append(row);
        });
        stateElement.hidden = records.length > 0; stateElement.classList.remove("is-error"); stateElement.querySelector(".trip-admin-spinner").hidden = true; table.hidden = records.length === 0;
        if (records.length) renderPagination(meta); else pagination.hidden = true;
    }
    async function load() {
        state.abort?.abort(); state.abort = new AbortController();
        const params = new URLSearchParams({ page: String(state.page), per_page: "10", sort: "created_at", direction: "desc" });
        if (state.search) params.set("search", state.search); if (state.status !== "all") params.set("status", state.status); if (state.from) params.set("start_from", state.from); if (state.to) params.set("start_to", state.to);
        showState("Loading trips…");
        try { const payload = await apiRequest(`/admin/trips?${params}`, { authenticated: true, signal: state.abort.signal }); render(payload?.data || [], payload?.meta || {}); }
        catch (error) { if (error.name === "AbortError") return; showState(error.message || "We could not load trips.", { error: true, retry: true }); }
    }
    async function showDetails(id, trigger) {
        if (state.busy) return; state.busy = true; state.restoreFocus = trigger || document.activeElement;
        const itemList = root.querySelector("[data-item-list]"); itemList.replaceChildren(); root.querySelector("[data-no-items]").hidden = true;
        const message = root.querySelector("[data-details-message]"); message.hidden = true; text("[data-detail-title]", "Loading trip…"); dialog.showModal();
        try {
            const payload = await apiRequest(`/admin/trips/${encodeURIComponent(id)}`, { authenticated: true }); const trip = payload?.data || payload;
            text("[data-detail-title]", trip.title); text("[data-traveler]", trip.traveler?.name); text("[data-email]", trip.traveler?.email); text("[data-dates]", `${date(trip.start_date)} – ${date(trip.end_date)}`);
            text("[data-detail-status]", statuses[trip.status] || trip.status); text("[data-travelers-count]", trip.travelers_count); text("[data-group]", trip.group_type); text("[data-budget]", trip.budget_level); text("[data-starting-point]", trip.starting_point); text("[data-ai]", trip.is_ai_generated ? "Yes" : "No"); text("[data-created]", date(trip.created_at)); text("[data-notes]", trip.notes);
            const items = Array.isArray(trip.itinerary_items) ? trip.itinerary_items : []; text("[data-item-count]", `(${items.length})`);
            items.forEach((item) => { const li = document.createElement("li"); const label = document.createElement("strong"); const meta = document.createElement("span"); label.textContent = `${item.resource?.name || "Unavailable resource"}`; meta.textContent = `${date(item.scheduled_date)} · Day ${item.day_number}, item ${item.position}${item.start_time ? ` · ${item.start_time.slice(0, 5)}` : ""} · ${item.resource_type || "Unknown type"}`; li.append(label, meta); itemList.append(li); });
            root.querySelector("[data-no-items]").hidden = items.length > 0;
            const link = root.querySelector("[data-open-itinerary]"); const url = new URL(link.href); url.searchParams.set("trip_id", String(trip.id)); link.href = url.toString();
        } catch (error) { text("[data-detail-title]", "Trip details unavailable"); message.textContent = error.message || "We could not load this trip."; message.hidden = false; }
        finally { state.busy = false; }
    }
    function close() { if (!dialog.open || state.busy) return; dialog.close(); state.restoreFocus?.focus?.(); }
    root.addEventListener("click", (event) => { const button = event.target.closest("button"); if (!button) return; if (button.matches("[data-retry]")) load(); if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); } if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); } if (button.matches("[data-close]")) close(); if (button.matches("[data-view]")) showDetails(button.closest("tr").dataset.id, button); });
    root.querySelector("[data-search]").addEventListener("input", (event) => { clearTimeout(state.timer); state.timer = setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 250); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    ["[data-start-from]", "[data-start-to]"].forEach((selector) => root.querySelector(selector).addEventListener("change", () => { state.from = root.querySelector("[data-start-from]").value; state.to = root.querySelector("[data-start-to]").value; state.page = 1; load(); }));
    dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); }); dialog.addEventListener("click", (event) => { if (event.target === dialog) close(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });
    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => { const user = response?.data || response; if (user.role !== "system_admin") { window.location.assign(user.role === "provider" ? "/workspace" : "/admin/dashboard"); return; } document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.email || "JST Admin"; }); document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = "System administrator"; }); document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden"); return load(); }).catch((error) => { showState(error.message || "We could not confirm your JST account.", { error: true, retry: true }); document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden"); });
}

export function initTrips() { const root = document.querySelector("[data-trips-page]"); if (root) initialize(root); }

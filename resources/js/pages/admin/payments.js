import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/payments.css";

const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeStyle: "short", timeZone: "Asia/Amman" });
const dateOnlyFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const typeLabels = { charge: "Charge", refund: "Refund" };
const statusLabels = { pending: "Pending", succeeded: "Succeeded", failed: "Failed" };
const methodLabels = { card: "Card", cliq: "CliQ", wallet: "Wallet", cash: "Cash" };

function formatDate(value, dateOnly = false) {
    if (!value) return "—";
    const parsed = new Date(value);
    if (Number.isNaN(parsed.getTime())) return "—";
    return (dateOnly ? dateOnlyFormat : dateFormat).format(parsed);
}

function formatAmount(amount, currency) {
    const value = Number(amount);
    if (!Number.isFinite(value)) return "—";
    if (!/^[A-Z]{3}$/.test(currency || "")) return `${value.toLocaleString("en-JO", { minimumFractionDigits: 3, maximumFractionDigits: 3 })} ${currency || ""}`.trim();
    try { return new Intl.NumberFormat("en-JO", { style: "currency", currency, minimumFractionDigits: 3, maximumFractionDigits: 3 }).format(value); }
    catch { return `${value.toLocaleString("en-JO", { minimumFractionDigits: 3, maximumFractionDigits: 3 })} ${currency}`; }
}

function initialize(root) {
    if (root.dataset.initialized === "true") return;
    root.dataset.initialized = "true";
    const rows = root.querySelector("[data-rows]");
    const template = root.querySelector("[data-row-template]");
    const table = root.querySelector("[data-table-wrap]");
    const stateElement = root.querySelector("[data-state]");
    const pagination = root.querySelector("[data-pagination]");
    const dialog = root.querySelector("[data-details-dialog]");
    const state = { page: 1, lastPage: 1, search: "", status: "all", type: "all", method: "all", currency: "", dateFrom: "", dateTo: "", busy: false, timer: 0, abort: null, restoreFocus: null };

    const text = (selector, value) => { const element = root.querySelector(selector); if (element) element.textContent = value ?? "—"; };
    function feedback(message, error = false) {
        const element = root.querySelector("[data-feedback]");
        element.textContent = message;
        element.hidden = !message;
        element.classList.toggle("is-error", error);
        element.classList.toggle("is-info", !error && Boolean(message));
    }
    function showState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren(); table.hidden = true; pagination.hidden = true; stateElement.hidden = false;
        text("[data-state-text]", message); root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error); stateElement.querySelector(".payments-admin-spinner").hidden = error;
    }
    function renderPagination(meta = {}) {
        const current = Number(meta.current_page || 1); state.lastPage = Math.max(1, Number(meta.last_page || 1));
        text("[data-page-summary]", `${Number(meta.total || 0).toLocaleString("en-JO")} transactions`);
        text("[data-page-label]", `Page ${current} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = current <= 1; root.querySelector("[data-next]").disabled = current >= state.lastPage; pagination.hidden = false;
    }
    function render(records, meta) {
        rows.replaceChildren();
        records.forEach((payment) => {
            const row = template.content.firstElementChild.cloneNode(true); row.dataset.id = String(payment.id);
            row.querySelector("[data-reference]").textContent = payment.transaction_reference || "—";
            row.querySelector("[data-traveler]").textContent = payment.booking?.traveler?.name || "—";
            row.querySelector("[data-service]").textContent = payment.booking?.service || "—";
            const type = row.querySelector("[data-type]"); type.textContent = typeLabels[payment.type] || payment.type || "—"; type.classList.toggle("is-refund", payment.type === "refund");
            row.querySelector("[data-amount]").textContent = formatAmount(payment.amount, payment.currency);
            const status = row.querySelector("[data-status]"); status.textContent = statusLabels[payment.status] || payment.status || "—"; ["pending", "succeeded", "failed"].forEach((value) => status.classList.toggle(`is-${value}`, payment.status === value));
            row.querySelector("[data-date]").textContent = formatDate(payment.transaction_date);
            rows.append(row);
        });
        stateElement.hidden = records.length > 0; stateElement.classList.remove("is-error"); stateElement.querySelector(".payments-admin-spinner").hidden = true; table.hidden = records.length === 0;
        if (records.length) renderPagination(meta); else pagination.hidden = true;
    }
    function queryString() {
        const params = new URLSearchParams({ page: String(state.page), per_page: "10", sort: "transaction_date", direction: "desc" });
        if (state.search) params.set("search", state.search);
        if (state.status !== "all") params.set("status", state.status);
        if (state.type !== "all") params.set("type", state.type);
        if (state.method !== "all") params.set("method", state.method);
        if (state.currency) params.set("currency", state.currency);
        if (state.dateFrom) params.set("date_from", state.dateFrom);
        if (state.dateTo) params.set("date_to", state.dateTo);
        return params;
    }
    async function load() {
        state.abort?.abort(); state.abort = new AbortController(); showState("Loading transactions…");
        try { const payload = await apiRequest(`/admin/payments?${queryString()}`, { authenticated: true, signal: state.abort.signal }); render(payload?.data || [], payload?.meta || {}); }
        catch (error) { if (error.name === "AbortError") return; showState(error.message || "We could not load payment transactions.", { error: true, retry: true }); }
    }
    function clearDetails() {
        ["[data-reference]", "[data-detail-type]", "[data-detail-amount]", "[data-detail-status]", "[data-detail-method]", "[data-detail-gateway]", "[data-detail-date]", "[data-booking-reference]", "[data-booking-service]", "[data-booking-traveler]", "[data-booking-email]", "[data-booking-date]", "[data-booking-status]", "[data-booking-payment-status]", "[data-initiator-name]", "[data-initiator-role]"].forEach((selector) => text(selector, "—"));
        root.querySelector("[data-related]").replaceChildren(); root.querySelector("[data-related-section]").hidden = true; root.querySelector("[data-initiator-section]").hidden = true;
    }
    function appendRelated(label, payment) {
        const relatedTemplate = root.querySelector("[data-related-template]"); const item = relatedTemplate.content.firstElementChild.cloneNode(true);
        item.querySelector("[data-related-type]").textContent = `${label}${payment.transaction_reference ? ` · ${payment.transaction_reference}` : ""}`;
        item.querySelector("[data-related-amount]").textContent = formatAmount(payment.amount, payment.currency);
        item.querySelector("[data-related-meta]").textContent = `${statusLabels[payment.status] || payment.status || "—"} · ${formatDate(payment.transaction_date)}`;
        root.querySelector("[data-related]").append(item);
    }
    async function showDetails(id, trigger) {
        if (state.busy) return;
        state.busy = true; state.restoreFocus = trigger || document.activeElement; clearDetails();
        const message = root.querySelector("[data-details-message]"); message.hidden = true; text("[data-detail-title]", "Loading transaction…"); dialog.showModal();
        try {
            const payload = await apiRequest(`/admin/payments/${encodeURIComponent(id)}`, { authenticated: true }); const payment = payload?.data || payload;
            text("[data-detail-title]", payment.transaction_reference || `${typeLabels[payment.type] || "Payment"} transaction`);
            text("[data-reference]", payment.transaction_reference); text("[data-detail-type]", typeLabels[payment.type] || payment.type); text("[data-detail-amount]", formatAmount(payment.amount, payment.currency)); text("[data-detail-status]", statusLabels[payment.status] || payment.status); text("[data-detail-method]", methodLabels[payment.method] || payment.method); text("[data-detail-gateway]", payment.gateway); text("[data-detail-date]", formatDate(payment.transaction_date));
            const booking = payment.booking;
            if (booking) { text("[data-booking-reference]", `Booking #${booking.reference}`); text("[data-booking-service]", booking.service); text("[data-booking-traveler]", booking.traveler?.name); text("[data-booking-email]", booking.traveler?.email); text("[data-booking-date]", formatDate(booking.booking_date, true)); text("[data-booking-status]", booking.status); text("[data-booking-payment-status]", booking.payment_status); }
            if (payment.parent_payment) appendRelated("Parent transaction", payment.parent_payment);
            (Array.isArray(payment.refunds) ? payment.refunds : []).forEach((refund) => appendRelated("Related refund", refund));
            root.querySelector("[data-related-section]").hidden = root.querySelector("[data-related]").children.length === 0;
            if (payment.initiator) { text("[data-initiator-name]", payment.initiator.name); text("[data-initiator-role]", payment.initiator.role); root.querySelector("[data-initiator-section]").hidden = false; }
        } catch (error) { text("[data-detail-title]", "Transaction details unavailable"); message.textContent = error.message || "We could not load this transaction."; message.hidden = false; }
        finally { state.busy = false; }
    }
    function close() { if (!dialog.open || state.busy) return; dialog.close(); state.restoreFocus?.focus?.(); }
    function filtersChanged() { state.page = 1; feedback(""); load(); }

    root.addEventListener("click", (event) => {
        const button = event.target.closest("button"); if (!button) return;
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close]")) close();
        if (button.matches("[data-view]")) showDetails(button.closest("tr").dataset.id, button);
    });
    root.querySelector("[data-search]").addEventListener("input", (event) => { clearTimeout(state.timer); state.timer = setTimeout(() => { state.search = event.target.value.trim(); filtersChanged(); }, 280); });
    ["[data-status]", "[data-type]", "[data-method]"].forEach((selector) => root.querySelector(selector).addEventListener("change", (event) => { const key = selector.slice(6, -1); state[key] = event.target.value; filtersChanged(); }));
    root.querySelector("[data-currency]").addEventListener("change", (event) => { state.currency = event.target.value.trim().toUpperCase(); event.target.value = state.currency; filtersChanged(); });
    ["[data-date-from]", "[data-date-to]"].forEach((selector) => root.querySelector(selector).addEventListener("change", () => {
        state.dateFrom = root.querySelector("[data-date-from]").value; state.dateTo = root.querySelector("[data-date-to]").value;
        if (state.dateFrom && state.dateTo && state.dateTo < state.dateFrom) { feedback("The end date must be on or after the start date.", true); return; }
        filtersChanged();
    }));
    dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); }); dialog.addEventListener("click", (event) => { if (event.target === dialog) close(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });
    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => {
        const user = response?.data || response;
        if (user.role !== "system_admin") { window.location.assign(user.role === "provider" ? "/workspace" : "/admin/dashboard"); return; }
        const name = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.email || "JST Admin";
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = "System administrator"; });
        document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden");
        return load();
    }).catch((error) => { showState(error.message || "We could not confirm your JST account.", { error: true, retry: true }); document.querySelector("[data-dashboard-app]")?.classList.remove("hidden"); document.querySelector("[data-dashboard-gate]")?.classList.add("hidden"); });
}

export function initPayments() { const root = document.querySelector("[data-payments-page]"); if (root) initialize(root); }

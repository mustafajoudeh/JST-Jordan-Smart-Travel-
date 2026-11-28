import { apiRequest, clearSession, getToken } from "../../api/client";
import "../../../css/pages/admin/destinations.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const currencyFormat = new Intl.NumberFormat("en-JO", { style: "currency", currency: "JOD", maximumFractionDigits: 2 });
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const statusLabels = { draft: "Draft", published: "Published", inactive: "Inactive" };

function setText(root, selector, value) {
    const element = root.querySelector(selector);
    if (element) element.textContent = value ?? "";
}

function formatDate(value) {
    if (!value) return "—";
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? "—" : dateFormat.format(date);
}

function formatOpeningHours(value) {
    if (!value || typeof value !== "object") return "—";
    const entries = Object.entries(value).filter(([, hours]) => hours !== null && hours !== undefined && hours !== "");
    if (!entries.length) return "—";
    return entries.map(([day, hours]) => {
        const label = day.replaceAll("_", " ");
        const formatted = Array.isArray(hours)
            ? hours.join("–")
            : typeof hours === "object"
                ? Object.values(hours).filter((part) => part !== null && part !== undefined && part !== "").join("–")
                : String(hours);
        return formatted ? `${label}: ${formatted}` : label;
    }).join(" · ");
}

function initialize(root) {
    if (root.dataset.initialized === "true") return;
    root.dataset.initialized = "true";

    const rows = root.querySelector("[data-rows]");
    const rowTemplate = root.querySelector("[data-row-template]");
    const stateElement = root.querySelector("[data-state]");
    const tableWrap = root.querySelector("[data-table-wrap]");
    const pagination = root.querySelector("[data-pagination]");
    const detailsDialog = root.querySelector("[data-details-dialog]");
    const statusDialog = root.querySelector("[data-status-dialog]");
    const statusForm = root.querySelector("[data-status-form]");
    const state = { page: 1, perPage: 10, search: "", status: "all", governorateId: "", categoryId: "", sort: "name", direction: "asc", lastPage: 1, records: new Map(), record: null, busy: false, abort: null, debounce: 0, detailRequest: 0, restoreFocus: null };

    function feedback(message, error = false) {
        const element = root.querySelector("[data-feedback]");
        element.textContent = message;
        element.hidden = !message;
        element.classList.toggle("is-error", error);
        element.classList.toggle("is-success", !error && Boolean(message));
    }

    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren();
        tableWrap.hidden = true;
        pagination.hidden = true;
        stateElement.hidden = false;
        setText(root, "[data-state-text]", message);
        root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error);
        stateElement.querySelector(".destinations-spinner").hidden = error;
    }

    function render(records) {
        rows.replaceChildren();
        state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = rowTemplate.content.firstElementChild.cloneNode(true);
            row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = record.name;
            row.querySelector("[data-description]").textContent = record.description || "No description";
            row.querySelector("[data-governorate-name]").textContent = record.governorate?.name || "—";
            row.querySelector("[data-category-name]").textContent = record.category?.name || "—";
            const cost = record.visit_info?.estimated_cost;
            row.querySelector("[data-cost]").textContent = cost === null || cost === undefined ? "—" : currencyFormat.format(Number(cost));
            row.querySelector("[data-created]").textContent = formatDate(record.created_at);
            const badge = row.querySelector("[data-status-badge]");
            badge.textContent = statusLabels[record.status] || record.status;
            badge.classList.toggle("is-draft", record.status === "draft");
            badge.classList.toggle("is-published", record.status === "published");
            badge.classList.toggle("is-inactive", record.status === "inactive");
            rows.append(row);
        });
        stateElement.hidden = records.length > 0;
        stateElement.classList.remove("is-error");
        tableWrap.hidden = records.length === 0;
    }

    function renderPagination(meta = {}) {
        const total = Number(meta.total || 0);
        state.page = Number(meta.current_page || 1);
        state.lastPage = Number(meta.last_page || 1);
        if (!total) {
            pagination.hidden = true;
            return;
        }
        setText(root, "[data-page-summary]", `Showing ${numberFormat.format(Number(meta.from || 0))}–${numberFormat.format(Number(meta.to || 0))} of ${numberFormat.format(total)}`);
        setText(root, "[data-page-label]", `Page ${state.page} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = state.page <= 1;
        root.querySelector("[data-next]").disabled = state.page >= state.lastPage;
        pagination.hidden = false;
    }

    function queryString() {
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), sort: state.sort, direction: state.direction, status: state.status });
        if (state.search) params.set("search", state.search);
        if (state.governorateId) params.set("governorate_id", state.governorateId);
        if (state.categoryId) params.set("category_id", state.categoryId);
        return params.toString();
    }

    async function load() {
        state.abort?.abort();
        const controller = new AbortController();
        state.abort = controller;
        setListState("Loading destinations…");
        try {
            const response = await apiRequest(`/destinations?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : [];
            render(records);
            renderPagination(response?.meta || {});
            if (!records.length) setText(root, "[data-state-text]", state.search || state.status !== "all" || state.governorateId || state.categoryId ? "No destinations match these filters." : "No destinations are available.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load destinations.", { error: true, retry: true });
        } finally {
            if (state.abort === controller) state.abort = null;
        }
    }

    async function loadFilterOptions() {
        const governorateSelect = root.querySelector("[data-governorate]");
        const categorySelect = root.querySelector("[data-category]");
        const requests = await Promise.allSettled([
            apiRequest("/admin/governorates?per_page=50&sort=name&direction=asc", { authenticated: true }),
            apiRequest("/admin/categories?per_page=50&sort=name&direction=asc", { authenticated: true }),
        ]);
        let failed = false;
        requests.forEach((result, index) => {
            const select = index === 0 ? governorateSelect : categorySelect;
            if (result.status === "rejected") {
                failed = true;
                select.disabled = true;
                return;
            }
            (Array.isArray(result.value?.data) ? result.value.data : []).forEach((record) => {
                select.add(new Option(record.name, String(record.id)));
            });
        });
        if (failed) feedback("Some destination filters could not be loaded. Search and the available filters still work.", true);
    }

    function clearDetails() {
        ["governorate", "category", "status", "creator", "address", "coordinates", "duration", "cost", "hours", "source", "verified", "created", "updated", "description", "tags"].forEach((field) => setText(root, `[data-detail-${field}]`, "—"));
        ["activities", "events", "experiences", "services", "favorites", "media"].forEach((field) => setText(root, `[data-detail-${field}]`, "0"));
    }

    async function showDetails(id) {
        state.restoreFocus = document.activeElement;
        state.record = null;
        const requestId = ++state.detailRequest;
        root.querySelector("[data-open-status]").disabled = true;
        clearDetails();
        setText(root, "[data-detail-title]", "Loading destination…");
        detailsDialog.showModal();
        try {
            const response = await apiRequest(`/destinations/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const record = response?.data || response;
            state.record = record;
            const visit = record.visit_info || {};
            const source = record.source || {};
            const counts = record.related_counts || {};
            const latitude = record.location?.latitude;
            const longitude = record.location?.longitude;
            setText(root, "[data-detail-title]", record.name);
            setText(root, "[data-detail-governorate]", record.governorate?.name || "—");
            setText(root, "[data-detail-category]", record.category?.name || "—");
            setText(root, "[data-detail-status]", statusLabels[record.status] || record.status);
            setText(root, "[data-detail-creator]", record.creator?.name || "—");
            setText(root, "[data-detail-address]", record.address || "—");
            setText(root, "[data-detail-coordinates]", latitude === null || latitude === undefined || longitude === null || longitude === undefined ? "—" : `${latitude}, ${longitude}`);
            setText(root, "[data-detail-duration]", visit.suggested_duration_min ? `${numberFormat.format(visit.suggested_duration_min)} minutes` : "—");
            setText(root, "[data-detail-cost]", visit.estimated_cost === null || visit.estimated_cost === undefined ? "—" : currencyFormat.format(Number(visit.estimated_cost)));
            setText(root, "[data-detail-hours]", formatOpeningHours(visit.opening_hours));
            setText(root, "[data-detail-source]", [source.type, source.url].filter(Boolean).join(" · ") || "—");
            setText(root, "[data-detail-verified]", formatDate(source.last_verified_at));
            setText(root, "[data-detail-created]", formatDate(record.created_at));
            setText(root, "[data-detail-updated]", formatDate(record.updated_at));
            setText(root, "[data-detail-description]", record.description || "No description provided.");
            setText(root, "[data-detail-tags]", Array.isArray(record.tags) && record.tags.length ? record.tags.join(" · ") : "—");
            ["activities", "events", "experiences", "services", "favorites", "media"].forEach((field) => setText(root, `[data-detail-${field}]`, numberFormat.format(counts[field] || 0)));
            root.querySelector("[data-open-status]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            setText(root, "[data-detail-title]", "Details unavailable");
            setText(root, "[data-detail-description]", error.message || "We could not load this destination.");
        }
    }

    function clearStatusError() {
        const error = root.querySelector("[data-status-error]");
        error.textContent = "";
        root.querySelector("[data-status-target]").removeAttribute("aria-invalid");
        const message = root.querySelector("[data-status-message]");
        message.textContent = "";
        message.hidden = true;
    }

    function openStatus(record) {
        state.restoreFocus = document.activeElement;
        state.record = record;
        clearStatusError();
        setText(root, "[data-status-title]", `Update status · ${record.name}`);
        setText(root, "[data-status-name]", record.name);
        setText(root, "[data-status-current]", statusLabels[record.status] || record.status);
        const select = root.querySelector("[data-status-target]");
        const options = [...select.options].filter((option) => option.value);
        options.forEach((option) => {
            const allowed = record.status !== "draft" && option.value !== record.status;
            option.hidden = !allowed;
            option.disabled = !allowed;
        });
        const target = record.status === "published" ? "inactive" : record.status === "inactive" ? "published" : "";
        select.value = target;
        const draft = record.status === "draft";
        select.disabled = draft;
        setText(root, "[data-status-impact]", draft
            ? "Draft destinations cannot be toggled through this status action."
            : target === "published"
                ? "Confirming this change will make the destination visible in traveler-facing listings."
                : "Confirming this change will remove the destination from traveler-facing listings.");
        root.querySelector("[data-confirm-status]").disabled = draft;
        statusDialog.showModal();
    }

    function close(dialog) {
        if (state.busy || !dialog.open) return;
        if (dialog === detailsDialog) state.detailRequest += 1;
        dialog.close();
        state.restoreFocus?.focus?.();
    }

    async function submitStatus(event) {
        event.preventDefault();
        if (state.busy || !state.record) return;
        clearStatusError();
        const select = root.querySelector("[data-status-target]");
        const targetStatus = select.value;
        if (!targetStatus) {
            setText(root, "[data-status-error]", "Choose a supported status.");
            select.setAttribute("aria-invalid", "true");
            select.focus();
            return;
        }
        const button = root.querySelector("[data-confirm-status]");
        const initialLabel = button.textContent;
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        button.textContent = "Updating…";
        try {
            await apiRequest(`/admin/destinations/${encodeURIComponent(state.record.id)}/status`, {
                method: "PATCH",
                body: { status: targetStatus },
                authenticated: true,
            });
            state.busy = false;
            statusDialog.close();
            feedback(`Destination ${statusLabels[targetStatus].toLowerCase()}.`);
            await load();
        } catch (error) {
            if (error.status === 422 && error.errors?.status) {
                setText(root, "[data-status-error]", Array.isArray(error.errors.status) ? error.errors.status[0] : String(error.errors.status));
                select.setAttribute("aria-invalid", "true");
            } else {
                const message = root.querySelector("[data-status-message]");
                message.textContent = error.message || "We could not update this destination status.";
                message.hidden = false;
            }
        } finally {
            state.busy = false;
            button.disabled = state.record?.status === "draft";
            button.removeAttribute("aria-busy");
            button.textContent = initialLabel;
        }
    }

    root.addEventListener("click", (event) => {
        const button = event.target.closest("button");
        if (!button) return;
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close-details]")) close(detailsDialog);
        if (button.matches("[data-close-status]")) close(statusDialog);
        if (button.matches("[data-open-status]") && state.record) { detailsDialog.close(); openStatus(state.record); }
        if (button.matches("[data-sort]")) {
            const sort = button.dataset.sort;
            state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc";
            state.sort = sort;
            state.page = 1;
            load();
            return;
        }
        if (button.matches("[data-view], [data-update-status]")) {
            const row = button.closest("tr[data-record-id]");
            const record = state.records.get(row?.dataset.recordId);
            if (!record) return;
            if (button.matches("[data-view]")) showDetails(record.id);
            if (button.matches("[data-update-status]")) openStatus(record);
        }
    });
    root.querySelector("[data-status-form]").addEventListener("submit", submitStatus);
    root.querySelectorAll("dialog").forEach((dialog) => {
        dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); });
        dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); });
    });
    root.querySelector("[data-search]").addEventListener("input", (event) => {
        window.clearTimeout(state.debounce);
        state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280);
    });
    root.querySelector("[data-governorate]").addEventListener("change", (event) => { state.governorateId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-category]").addEventListener("change", (event) => { state.categoryId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-status-target]").addEventListener("change", clearStatusError);
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });

    function revealDashboard() {
        document.querySelector("[data-dashboard-app]")?.classList.remove("hidden");
        document.querySelector("[data-dashboard-gate]")?.classList.add("hidden");
    }

    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => {
        const user = response?.data || response;
        if (!["system_admin", "content_admin"].includes(user.role)) { window.location.assign(user.role === "provider" ? "/workspace" : "/"); return; }
        revealDashboard();
        const name = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.email || "JST Admin";
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = user.role === "content_admin" ? "Content administrator" : "System administrator"; });
        const workspace = document.querySelector("[data-workspace-label]");
        if (workspace) workspace.textContent = user.role === "content_admin" ? "Content administration" : "System administration";
        load();
        loadFilterOptions();
    }).catch((error) => {
        revealDashboard();
        setListState(error.message || "We could not confirm your JST account.", { error: true, retry: true });
    });

    document.querySelectorAll("[data-logout]").forEach((button) => {
        button.addEventListener("click", async () => {
            try {
                await apiRequest("/logout", { method: "POST", authenticated: true });
            } catch {
                clearSession();
            }
            clearSession();
            window.location.assign("/");
        });
    });
}

export function initDestinations() {
    const root = document.querySelector("[data-destinations-page]");
    if (root) initialize(root);
}

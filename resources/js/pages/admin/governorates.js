import { apiRequest, getToken } from "../../api/client";
import "../../../css/pages/admin/governorates.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });

function text(root, selector, value) {
    const element = root.querySelector(selector);
    if (element) element.textContent = value ?? "";
}

function initialize(root) {
    if (root.dataset.initialized === "true") return;
    root.dataset.initialized = "true";

    const rows = root.querySelector("[data-rows]");
    const rowTemplate = root.querySelector("[data-row-template]");
    const stateElement = root.querySelector("[data-state]");
    const tableWrap = root.querySelector("[data-table-wrap]");
    const pagination = root.querySelector("[data-pagination]");
    const formDialog = root.querySelector("[data-form-dialog]");
    const detailsDialog = root.querySelector("[data-details-dialog]");
    const deleteDialog = root.querySelector("[data-delete-dialog]");
    const form = root.querySelector("[data-form]");
    const state = { page: 1, perPage: 10, search: "", status: "all", lastPage: 1, records: new Map(), record: null, mode: "create", busy: false, abort: null, debounce: 0, restoreFocus: null };

    function listState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren();
        tableWrap.hidden = true;
        pagination.hidden = true;
        stateElement.hidden = false;
        root.querySelector("[data-state-text]").textContent = message;
        root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error);
        stateElement.querySelector(".governorates-spinner").hidden = error;
    }

    function render(records) {
        rows.replaceChildren();
        state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = rowTemplate.content.firstElementChild.cloneNode(true);
            row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = record.name;
            row.querySelector("[data-description]").textContent = record.description || "No description";
            row.querySelector("[data-destinations]").textContent = numberFormat.format(record.related_counts?.destinations || 0);
            row.querySelector("[data-events]").textContent = numberFormat.format(record.related_counts?.events || 0);
            row.querySelector("[data-providers]").textContent = numberFormat.format(record.related_counts?.providers || 0);
            const badge = row.querySelector("[data-status-badge]");
            badge.textContent = record.is_active ? "Active" : "Inactive";
            badge.classList.toggle("is-active", Boolean(record.is_active));
            badge.classList.toggle("is-inactive", !record.is_active);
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
        if (!total || state.lastPage < 1) {
            pagination.hidden = true;
            return;
        }
        const from = Number(meta.from || 0);
        const to = Number(meta.to || 0);
        text(root, "[data-page-summary]", `Showing ${numberFormat.format(from)}–${numberFormat.format(to)} of ${numberFormat.format(total)}`);
        text(root, "[data-page-label]", `Page ${state.page} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = state.page <= 1;
        root.querySelector("[data-next]").disabled = state.page >= state.lastPage;
        pagination.hidden = false;
    }

    async function load() {
        state.abort?.abort();
        const controller = new AbortController();
        state.abort = controller;
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), sort: "name", direction: "asc", search: state.search, status: state.status });
        listState("Loading governorates…");
        try {
            const response = await apiRequest(`/admin/governorates?${params}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : [];
            render(records);
            renderPagination(response?.meta || {});
            if (!records.length) text(root, "[data-state-text]", state.search || state.status !== "all" ? "No governorates match these filters." : "No governorates have been added yet.");
        } catch (error) {
            if (error.name === "AbortError") return;
            listState(error.message || "We could not load governorates.", { error: true, retry: true });
        } finally {
            if (state.abort === controller) state.abort = null;
        }
    }

    function showFeedback(message, error = false) {
        const feedback = root.querySelector("[data-feedback]");
        feedback.textContent = message;
        feedback.hidden = !message;
        feedback.classList.toggle("is-error", error);
        feedback.classList.toggle("is-success", !error && Boolean(message));
    }

    function revealDashboard() {
        document.querySelector("[data-dashboard-app]")?.classList.remove("hidden");
        document.querySelector("[data-dashboard-gate]")?.classList.add("hidden");
    }

    function clearFormErrors() {
        form.querySelectorAll("[data-error]").forEach((element) => { element.textContent = ""; });
        form.querySelectorAll("[aria-invalid='true']").forEach((element) => element.removeAttribute("aria-invalid"));
        const message = form.querySelector("[data-form-message]");
        message.textContent = "";
        message.hidden = true;
    }

    function openForm(mode, record = null) {
        state.restoreFocus = document.activeElement;
        state.mode = mode;
        state.record = record;
        clearFormErrors();
        form.reset();
        form.elements.name.value = record?.name || "";
        form.elements.description.value = record?.description || "";
        form.elements.is_active.checked = record?.is_active ?? true;
        text(root, "[data-form-title]", mode === "edit" ? `Edit ${record.name}` : "Add governorate");
        text(root, "[data-form-eyebrow]", mode === "edit" ? "Update record" : "New record");
        text(root, "[data-submit-label]", mode === "edit" ? "Save changes" : "Create governorate");
        formDialog.showModal();
        form.elements.name.focus();
    }

    async function showDetails(id) {
        state.restoreFocus = document.activeElement;
        detailsDialog.showModal();
        text(root, "[data-detail-title]", "Loading details…");
        try {
            const response = await apiRequest(`/admin/governorates/${encodeURIComponent(id)}`, { authenticated: true });
            const record = response?.data || response;
            state.record = record;
            text(root, "[data-detail-title]", record.name);
            text(root, "[data-detail-status]", record.is_active ? "Active" : "Inactive");
            text(root, "[data-detail-updated]", record.updated_at ? dateFormat.format(new Date(record.updated_at)) : "—");
            text(root, "[data-detail-description]", record.description || "No description provided.");
            text(root, "[data-detail-destinations]", numberFormat.format(record.related_counts?.destinations || 0));
            text(root, "[data-detail-events]", numberFormat.format(record.related_counts?.events || 0));
            text(root, "[data-detail-providers]", numberFormat.format(record.related_counts?.providers || 0));
        } catch (error) {
            text(root, "[data-detail-title]", "Details unavailable");
            text(root, "[data-detail-description]", error.message || "We could not load this governorate.");
        }
    }

    function openDelete(record) {
        state.restoreFocus = document.activeElement;
        state.record = record;
        text(root, "[data-delete-copy]", `This will permanently remove ${record.name}. Governorates linked to destinations, events, or providers cannot be deleted.`);
        const message = root.querySelector("[data-delete-message]");
        message.hidden = true;
        message.textContent = "";
        deleteDialog.showModal();
    }

    function close(dialog) {
        if (state.busy || !dialog.open) return;
        dialog.close();
        state.restoreFocus?.focus?.();
    }

    async function submit(event) {
        event.preventDefault();
        if (state.busy) return;
        clearFormErrors();
        const payload = { name: form.elements.name.value.trim(), description: form.elements.description.value.trim() || null, is_active: form.elements.is_active.checked };
        const button = root.querySelector("[data-submit]");
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        text(root, "[data-submit-label]", "Saving…");
        try {
            await apiRequest(state.mode === "edit" ? `/admin/governorates/${encodeURIComponent(state.record.id)}` : "/admin/governorates", { method: state.mode === "edit" ? "PUT" : "POST", body: payload, authenticated: true });
            state.busy = false;
            formDialog.close();
            showFeedback(state.mode === "edit" ? "Governorate updated." : "Governorate created.");
            await load();
        } catch (error) {
            if (error.status === 422 && error.errors) {
                Object.entries(error.errors).forEach(([field, messages]) => {
                    const input = form.elements[field];
                    const target = form.querySelector(`[data-error='${field}']`);
                    if (target) target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
                    input?.setAttribute("aria-invalid", "true");
                });
            } else {
                const message = form.querySelector("[data-form-message]");
                message.textContent = error.message || "We could not save this governorate.";
                message.hidden = false;
            }
        } finally {
            state.busy = false;
            button.disabled = false;
            button.removeAttribute("aria-busy");
            text(root, "[data-submit-label]", state.mode === "edit" ? "Save changes" : "Create governorate");
        }
    }

    async function confirmDelete() {
        if (state.busy || !state.record) return;
        const button = root.querySelector("[data-confirm-delete]");
        const message = root.querySelector("[data-delete-message]");
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        button.textContent = "Deleting…";
        try {
            await apiRequest(`/admin/governorates/${encodeURIComponent(state.record.id)}`, { method: "DELETE", authenticated: true });
            state.busy = false;
            deleteDialog.close();
            showFeedback("Governorate deleted.");
            if (rows.children.length === 1 && state.page > 1) state.page -= 1;
            await load();
        } catch (error) {
            message.textContent = error.message || "We could not delete this governorate.";
            message.hidden = false;
        } finally {
            state.busy = false;
            button.disabled = false;
            button.removeAttribute("aria-busy");
            button.textContent = "Delete governorate";
        }
    }

    root.addEventListener("click", (event) => {
        const button = event.target.closest("button");
        if (!button) return;
        if (button.matches("[data-open-create]")) openForm("create");
        if (button.matches("[data-retry]")) load();
        if (button.matches("[data-previous]") && state.page > 1) { state.page -= 1; load(); }
        if (button.matches("[data-next]") && state.page < state.lastPage) { state.page += 1; load(); }
        if (button.matches("[data-close-form]")) close(formDialog);
        if (button.matches("[data-close-details]")) close(detailsDialog);
        if (button.matches("[data-close-delete]")) close(deleteDialog);
        if (button.matches("[data-detail-edit]") && state.record) { detailsDialog.close(); openForm("edit", state.record); }
        if (button.matches("[data-confirm-delete]")) confirmDelete();
        const row = button.closest("tr[data-record-id]");
        if (!row) return;
        const record = state.records.get(row.dataset.recordId);
        if (button.matches("[data-view]")) showDetails(row.dataset.recordId);
        if (button.matches("[data-edit]")) openForm("edit", record);
        if (button.matches("[data-delete]")) openDelete(record);
    });
    form.addEventListener("submit", submit);
    root.querySelectorAll("dialog").forEach((dialog) => {
        dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); });
        dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); });
    });
    root.querySelector("[data-search]").addEventListener("input", (event) => {
        window.clearTimeout(state.debounce);
        state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280);
    });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });

    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => {
        const user = response?.data || response;
        if (!['system_admin', 'content_admin'].includes(user.role)) { window.location.assign(user.role === 'provider' ? '/workspace' : '/'); return; }
        revealDashboard();
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.email; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = user.role === "content_admin" ? "Content administrator" : "System administrator"; });
        load();
    }).catch((error) => {
        revealDashboard();
        listState(error.message || "We could not confirm your JST account.", { error: true, retry: true });
    });
}

export function initGovernorates() {
    const root = document.querySelector("[data-governorates-page]");
    if (root) initialize(root);
}

import { apiRequest, clearSession, getToken } from "../../api/client";
import "../../../css/pages/admin/categories.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });

function setText(root, selector, value) {
    const element = root.querySelector(selector);
    if (element) element.textContent = value ?? "";
}

function formatDate(value) {
    if (!value) return "—";
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? "—" : dateFormat.format(date);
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
    const state = { page: 1, perPage: 10, search: "", status: "all", kind: "all", sort: "name", direction: "asc", lastPage: 1, records: new Map(), record: null, mode: "create", busy: false, abort: null, debounce: 0, restoreFocus: null };

    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren();
        tableWrap.hidden = true;
        pagination.hidden = true;
        stateElement.hidden = false;
        setText(root, "[data-state-text]", message);
        root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error);
        stateElement.querySelector(".categories-spinner").hidden = error;
    }

    function render(records) {
        rows.replaceChildren();
        state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = rowTemplate.content.firstElementChild.cloneNode(true);
            const counts = record.related_counts || {};
            row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = record.name;
            row.querySelector("[data-description]").textContent = record.description || "No description";
            row.querySelector("[data-destinations]").textContent = numberFormat.format(counts.destinations || 0);
            row.querySelector("[data-activities]").textContent = numberFormat.format(counts.activities || 0);
            row.querySelector("[data-services]").textContent = numberFormat.format(counts.services || 0);
            const kind = row.querySelector("[data-kind-badge]");
            kind.textContent = record.kind === "service" ? "Services" : "Tourism";
            kind.classList.toggle("is-service", record.kind === "service");
            kind.classList.toggle("is-tourism", record.kind === "tourism");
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
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), sort: state.sort, direction: state.direction, status: state.status, kind: state.kind });
        if (state.search) params.set("search", state.search);
        return params.toString();
    }

    async function load() {
        state.abort?.abort();
        const controller = new AbortController();
        state.abort = controller;
        setListState("Loading categories…");
        try {
            const response = await apiRequest(`/admin/categories?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : [];
            render(records);
            renderPagination(response?.meta || {});
            if (!records.length) setText(root, "[data-state-text]", state.search || state.status !== "all" || state.kind !== "all" ? "No categories match these filters." : "No categories have been added yet.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load categories.", { error: true, retry: true });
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
        form.elements.kind.value = record?.kind || "tourism";
        form.elements.name.value = record?.name || "";
        form.elements.description.value = record?.description || "";
        form.elements.is_active.checked = record?.is_active ?? true;
        setText(root, "[data-form-title]", mode === "edit" ? `Edit ${record.name}` : "Add category");
        setText(root, "[data-form-eyebrow]", mode === "edit" ? "Update record" : "New record");
        setText(root, "[data-submit-label]", mode === "edit" ? "Save changes" : "Create category");
        formDialog.showModal();
        form.elements.kind.focus();
    }

    async function showDetails(id) {
        state.restoreFocus = document.activeElement;
        state.record = null;
        root.querySelector("[data-detail-edit]").disabled = true;
        detailsDialog.showModal();
        setText(root, "[data-detail-title]", "Loading details…");
        setText(root, "[data-detail-kind]", "—");
        setText(root, "[data-detail-status]", "—");
        setText(root, "[data-detail-updated]", "—");
        setText(root, "[data-detail-description]", "Loading category details…");
        ["destinations", "activities", "services", "providers", "travelers"].forEach((field) => setText(root, `[data-detail-${field}]`, "—"));
        try {
            const response = await apiRequest(`/admin/categories/${encodeURIComponent(id)}`, { authenticated: true });
            const record = response?.data || response;
            state.record = record;
            setText(root, "[data-detail-title]", record.name);
            setText(root, "[data-detail-kind]", record.kind === "service" ? "Services" : "Tourism");
            setText(root, "[data-detail-status]", record.is_active ? "Active" : "Inactive");
            setText(root, "[data-detail-updated]", formatDate(record.updated_at));
            setText(root, "[data-detail-description]", record.description || "No description provided.");
            const counts = record.related_counts || {};
            setText(root, "[data-detail-destinations]", numberFormat.format(counts.destinations || 0));
            setText(root, "[data-detail-activities]", numberFormat.format(counts.activities || 0));
            setText(root, "[data-detail-services]", numberFormat.format(counts.services || 0));
            setText(root, "[data-detail-providers]", numberFormat.format(counts.providers || 0));
            setText(root, "[data-detail-travelers]", numberFormat.format(counts.travelers || 0));
            root.querySelector("[data-detail-edit]").disabled = false;
        } catch (error) {
            setText(root, "[data-detail-title]", "Details unavailable");
            setText(root, "[data-detail-description]", error.message || "We could not load this category.");
            root.querySelector("[data-detail-edit]").disabled = true;
        }
    }

    function openDelete(record) {
        state.restoreFocus = document.activeElement;
        state.record = record;
        setText(root, "[data-delete-copy]", `This will permanently remove ${record.name}. Categories linked to destinations, activities, services, providers, or traveler interests cannot be deleted.`);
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
        const payload = { kind: form.elements.kind.value, name: form.elements.name.value.trim(), description: form.elements.description.value.trim() || null, is_active: form.elements.is_active.checked };
        const missing = [];
        if (!payload.kind) missing.push("kind");
        if (!payload.name) missing.push("name");
        if (missing.length) {
            missing.forEach((field) => {
                form.querySelector(`[data-error='${field}']`).textContent = field === "name" ? "Enter a category name." : "Choose a category type.";
                form.elements[field].setAttribute("aria-invalid", "true");
            });
            form.elements[missing[0]].focus();
            return;
        }
        const button = root.querySelector("[data-submit]");
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        setText(root, "[data-submit-label]", "Saving…");
        const mode = state.mode;
        try {
            await apiRequest(mode === "edit" ? `/admin/categories/${encodeURIComponent(state.record.id)}` : "/admin/categories", { method: mode === "edit" ? "PUT" : "POST", body: payload, authenticated: true });
            state.busy = false;
            formDialog.close();
            showFeedback(mode === "edit" ? "Category updated." : "Category created.");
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
                message.textContent = error.message || "We could not save this category.";
                message.hidden = false;
            }
        } finally {
            state.busy = false;
            button.disabled = false;
            button.removeAttribute("aria-busy");
            setText(root, "[data-submit-label]", mode === "edit" ? "Save changes" : "Create category");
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
            await apiRequest(`/admin/categories/${encodeURIComponent(state.record.id)}`, { method: "DELETE", authenticated: true });
            state.busy = false;
            deleteDialog.close();
            showFeedback("Category deleted.");
            if (rows.children.length === 1 && state.page > 1) state.page -= 1;
            await load();
        } catch (error) {
            message.textContent = error.message || "We could not delete this category.";
            message.hidden = false;
        } finally {
            state.busy = false;
            button.disabled = false;
            button.removeAttribute("aria-busy");
            button.textContent = "Delete category";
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
        if (button.matches("[data-sort]")) {
            const sort = button.dataset.sort;
            state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc";
            state.sort = sort;
            state.page = 1;
            load();
            return;
        }
        if (button.matches("[data-view], [data-edit], [data-delete]")) {
            const row = button.closest("tr[data-record-id]");
            const record = state.records.get(row?.dataset.recordId);
            if (!record) return;
            if (button.matches("[data-view]")) showDetails(row.dataset.recordId);
            if (button.matches("[data-edit]")) openForm("edit", record);
            if (button.matches("[data-delete]")) openDelete(record);
        }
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
    root.querySelector("[data-kind]").addEventListener("change", (event) => { state.kind = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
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

export function initCategories() {
    const root = document.querySelector("[data-categories-page]");
    if (root) initialize(root);
}

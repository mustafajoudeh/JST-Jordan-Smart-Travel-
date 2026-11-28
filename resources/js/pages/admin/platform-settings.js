import { apiRequest, clearSession, getToken } from "../../api/client";
import "../../../css/pages/admin/platform-settings.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const sensitiveKeyPattern = /(?:password|secret|token|api[_-]?key|private[_-]?key|credential|client[_-]?secret)/i;

function setText(root, selector, value) {
    const element = root.querySelector(selector);
    if (element) element.textContent = value ?? "";
}

function formatDate(value) {
    if (!value) return "—";
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? "—" : dateFormat.format(date);
}

function isSensitiveName(value) {
    return sensitiveKeyPattern.test(String(value || "").replace(/\s+/g, "_"));
}

function valueDisplay(record) {
    if (record.is_sensitive) return record.has_value ? "Saved value hidden" : "Not set";
    if (record.value_type === "boolean") return ["true", "1"].includes(String(record.value).toLowerCase()) ? "Enabled" : "Disabled";
    return record.value === null || record.value === "" ? "—" : String(record.value);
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
    const valueControlContainer = root.querySelector("[data-value-control]");
    const state = { page: 1, perPage: 10, search: "", group: "all", sort: "key", direction: "asc", lastPage: 1, records: new Map(), record: null, mode: "create", busy: false, abort: null, debounce: 0, restoreFocus: null, detailRequest: 0, sensitiveInput: false };

    function setListState(message, { error = false, retry = false } = {}) {
        rows.replaceChildren();
        tableWrap.hidden = true;
        pagination.hidden = true;
        stateElement.hidden = false;
        setText(root, "[data-state-text]", message);
        root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error);
        stateElement.querySelector(".platform-settings-spinner").hidden = error;
    }

    function render(records) {
        rows.replaceChildren();
        state.records = new Map(records.map((record) => [String(record.key), record]));
        records.forEach((record) => {
            const row = rowTemplate.content.firstElementChild.cloneNode(true);
            row.dataset.settingKey = String(record.key);
            row.querySelector("[data-name]").textContent = record.name;
            row.querySelector("[data-description]").textContent = record.description || "No description";
            row.querySelector("[data-group-label]").textContent = record.group_label;
            row.querySelector("[data-type]").textContent = record.value_type;
            const value = row.querySelector("[data-value]");
            value.textContent = valueDisplay(record);
            value.classList.toggle("is-hidden", Boolean(record.is_sensitive));
            const scope = row.querySelector("[data-scope]");
            scope.textContent = record.is_protected ? "Core" : "Custom";
            scope.classList.toggle("is-protected", Boolean(record.is_protected));
            scope.classList.toggle("is-custom", !record.is_protected);
            row.querySelector("[data-updated]").textContent = formatDate(record.updated_at);
            row.querySelector("[data-delete]").disabled = Boolean(record.is_protected);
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
        const params = new URLSearchParams({ page: String(state.page), per_page: String(state.perPage), sort: state.sort, direction: state.direction, group: state.group });
        if (state.search) params.set("search", state.search);
        return params.toString();
    }

    async function load() {
        state.abort?.abort();
        const controller = new AbortController();
        state.abort = controller;
        setListState("Loading settings…");
        try {
            const response = await apiRequest(`/admin/platform-settings?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : [];
            render(records);
            renderPagination(response?.meta || {});
            if (!records.length) setText(root, "[data-state-text]", state.search || state.group !== "all" ? "No settings match these filters." : "No platform settings are available.");
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load platform settings.", { error: true, retry: true });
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

    function valueControl() {
        return valueControlContainer.querySelector('[name="value"]');
    }

    function updateValueControl(type, { value = "", sensitive = false, optional = false, hasValue = false, preserve = false } = {}) {
        const previous = preserve ? valueControl()?.value : value;
        const template = root.querySelector(`[data-value-${type}]`);
        valueControlContainer.replaceChildren(template.content.cloneNode(true));
        const control = valueControl();
        control.required = !optional;
        const keepOption = control.querySelector("[data-keep-value]");
        if (keepOption) keepOption.hidden = !optional;
        if (sensitive && control instanceof HTMLInputElement) {
            control.type = "password";
            control.autocomplete = "new-password";
            control.placeholder = optional ? "Leave blank to keep the saved value" : "Enter a sensitive value";
        }
        if (type === "boolean") {
            control.value = optional && (previous === "" || previous === null || previous === undefined)
                ? ""
                : ["false", "0"].includes(String(previous).toLowerCase()) ? "false" : "true";
        } else if (previous !== null && previous !== undefined) {
            control.value = String(previous);
        }
        root.querySelector("[data-value-optional]").hidden = !optional;
        const hint = sensitive
            ? optional && hasValue ? "Leave blank to keep the saved value. JST never returns the existing value." : "Sensitive values are masked and never returned by JST."
            : "";
        setText(root, "[data-value-hint]", hint);
        return control;
    }

    function openForm(mode, record = null) {
        state.restoreFocus = document.activeElement;
        state.mode = mode;
        state.record = record;
        clearFormErrors();
        form.reset();
        const creating = mode === "create";
        root.querySelector("[data-create-name]").hidden = !creating;
        root.querySelector("[data-edit-name]").hidden = creating;
        root.querySelector("[data-setting-name]").textContent = record?.name || "";
        const protectedNote = root.querySelector("[data-setting-protection]");
        protectedNote.textContent = record?.is_protected ? "Core setting · value can be updated, type and removal are protected." : "Custom setting";
        const type = root.querySelector('[name="value_type"]');
        type.value = record?.value_type || "string";
        type.disabled = Boolean(record?.is_protected);
        const sensitive = record ? Boolean(record.is_sensitive) : false;
        state.sensitiveInput = sensitive;
        updateValueControl(type.value, { value: record && !sensitive ? record.value : "", sensitive, optional: Boolean(record && sensitive), hasValue: Boolean(record?.has_value) });
        form.elements.description.value = record?.description || "";
        setText(root, "[data-form-title]", creating ? "Add setting" : `Edit ${record.name}`);
        setText(root, "[data-form-eyebrow]", creating ? "New setting" : record.is_protected ? "Core setting" : "Custom setting");
        setText(root, "[data-submit-label]", creating ? "Create setting" : "Save changes");
        formDialog.showModal();
        const firstControl = creating ? form.elements.name : type;
        firstControl.focus();
    }

    async function showDetails(key) {
        state.restoreFocus = document.activeElement;
        const requestId = ++state.detailRequest;
        state.record = null;
        root.querySelector("[data-detail-edit]").disabled = true;
        root.querySelector("[data-detail-delete]").hidden = true;
        root.querySelector("[data-sensitive-note]").hidden = true;
        detailsDialog.showModal();
        setText(root, "[data-detail-title]", "Loading setting…");
        setText(root, "[data-detail-group]", "—");
        setText(root, "[data-detail-type]", "—");
        setText(root, "[data-detail-scope]", "—");
        setText(root, "[data-detail-updated]", "—");
        setText(root, "[data-detail-value]", "Loading setting value…");
        setText(root, "[data-detail-description]", "—");
        try {
            const response = await apiRequest(`/admin/platform-settings/${encodeURIComponent(key)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const record = response?.data || response;
            state.record = record;
            setText(root, "[data-detail-title]", record.name);
            setText(root, "[data-detail-group]", record.group_label);
            setText(root, "[data-detail-type]", record.value_type);
            setText(root, "[data-detail-scope]", record.is_protected ? "Core setting · protected" : "Custom setting");
            setText(root, "[data-detail-updated]", formatDate(record.updated_at));
            setText(root, "[data-detail-value]", valueDisplay(record));
            setText(root, "[data-detail-description]", record.description || "No description provided.");
            root.querySelector("[data-sensitive-note]").hidden = !record.is_sensitive;
            root.querySelector("[data-detail-delete]").hidden = Boolean(record.is_protected);
            root.querySelector("[data-detail-edit]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            setText(root, "[data-detail-title]", "Details unavailable");
            setText(root, "[data-detail-value]", error.message || "We could not load this setting.");
            root.querySelector("[data-detail-delete]").hidden = true;
        }
    }

    function openDelete(record) {
        if (record.is_protected) return;
        state.restoreFocus = document.activeElement;
        state.record = record;
        setText(root, "[data-delete-copy]", `This will permanently remove the custom setting “${record.name}”.`);
        const message = root.querySelector("[data-delete-message]");
        message.hidden = true;
        message.textContent = "";
        deleteDialog.showModal();
    }

    function close(dialog) {
        if (state.busy || !dialog.open) return;
        if (dialog === detailsDialog) state.detailRequest += 1;
        dialog.close();
        if (dialog === formDialog) {
            form.reset();
            const value = valueControl();
            if (value) value.value = "";
        }
        state.restoreFocus?.focus?.();
    }

    async function submit(event) {
        event.preventDefault();
        if (state.busy) return;
        clearFormErrors();
        const name = form.querySelector('[name="name"]');
        const type = form.elements.value_type.value;
        const value = valueControl();
        const sensitive = state.record ? Boolean(state.record.is_sensitive) : isSensitiveName(name.value);
        const payload = {
            value_type: type,
            value: value.value,
            description: form.elements.description.value.trim() || null,
        };
        if (state.mode === "create") payload.name = name.value.trim();
        const invalid = [];
        if (state.mode === "create" && !payload.name) invalid.push("name");
        if (!type) invalid.push("value_type");
        if (!payload.value && !(state.mode === "edit" && sensitive)) invalid.push("value");
        if (invalid.length) {
            invalid.forEach((field) => {
                const messages = { name: "Enter a setting name.", value_type: "Choose a value type.", value: "Enter a value for this setting." };
                form.querySelector(`[data-error='${field}']`).textContent = messages[field];
                form.querySelector(`[name='${field}']`)?.setAttribute("aria-invalid", "true");
            });
            form.querySelector(`[name='${invalid[0]}']`)?.focus();
            return;
        }
        const button = root.querySelector("[data-submit]");
        const mode = state.mode;
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        setText(root, "[data-submit-label]", "Saving…");
        try {
            await apiRequest(mode === "edit" ? `/admin/platform-settings/${encodeURIComponent(state.record.key)}` : "/admin/platform-settings", {
                method: mode === "edit" ? "PUT" : "POST",
                body: payload,
                authenticated: true,
            });
            state.busy = false;
            formDialog.close();
            form.reset();
            if (valueControl()) valueControl().value = "";
            showFeedback(mode === "edit" ? "Setting updated." : "Setting created.");
            await load();
        } catch (error) {
            if (error.status === 422 && error.errors) {
                Object.entries(error.errors).forEach(([field, messages]) => {
                    const input = form.querySelector(`[name='${field}']`);
                    const target = form.querySelector(`[data-error='${field}']`);
                    if (target) target.textContent = Array.isArray(messages) ? messages[0] : String(messages);
                    input?.setAttribute("aria-invalid", "true");
                });
            } else {
                const message = form.querySelector("[data-form-message]");
                message.textContent = error.message || "We could not save this setting.";
                message.hidden = false;
            }
        } finally {
            state.busy = false;
            button.disabled = false;
            button.removeAttribute("aria-busy");
            setText(root, "[data-submit-label]", mode === "edit" ? "Save changes" : "Create setting");
        }
    }

    async function confirmDelete() {
        if (state.busy || !state.record || state.record.is_protected) return;
        const button = root.querySelector("[data-confirm-delete]");
        const message = root.querySelector("[data-delete-message]");
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        button.textContent = "Deleting…";
        try {
            await apiRequest(`/admin/platform-settings/${encodeURIComponent(state.record.key)}`, { method: "DELETE", authenticated: true });
            state.busy = false;
            deleteDialog.close();
            showFeedback("Setting deleted.");
            if (rows.children.length === 1 && state.page > 1) state.page -= 1;
            await load();
        } catch (error) {
            message.textContent = error.message || "We could not delete this setting.";
            message.hidden = false;
        } finally {
            state.busy = false;
            button.disabled = false;
            button.removeAttribute("aria-busy");
            button.textContent = "Delete setting";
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
        if (button.matches("[data-detail-delete]") && state.record && !state.record.is_protected) { detailsDialog.close(); openDelete(state.record); }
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
            const row = button.closest("tr[data-setting-key]");
            const record = state.records.get(row?.dataset.settingKey);
            if (!record) return;
            if (button.matches("[data-view]")) showDetails(record.key);
            if (button.matches("[data-edit]")) openForm("edit", record);
            if (button.matches("[data-delete]")) openDelete(record);
        }
    });
    form.addEventListener("submit", submit);
    root.querySelectorAll("dialog").forEach((dialog) => {
        dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); });
        dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); });
        dialog.addEventListener("close", () => {
            if (dialog !== formDialog) return;
            form.reset();
            const value = valueControl();
            if (value) value.value = "";
        });
    });
    root.querySelector("[data-search]").addEventListener("input", (event) => {
        window.clearTimeout(state.debounce);
        state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280);
    });
    root.querySelector("[data-group]").addEventListener("change", (event) => { state.group = event.target.value; state.page = 1; load(); });
    form.elements.value_type.addEventListener("change", (event) => {
        const sensitive = state.record ? Boolean(state.record.is_sensitive) : isSensitiveName(form.querySelector('[name="name"]').value);
        updateValueControl(event.target.value, { sensitive, optional: Boolean(state.record?.is_sensitive), hasValue: Boolean(state.record?.has_value), preserve: true });
    });
    form.querySelector('[name="name"]').addEventListener("input", () => {
        if (state.mode !== "create") return;
        const sensitive = isSensitiveName(form.querySelector('[name="name"]').value);
        updateValueControl(form.elements.value_type.value, { sensitive, value: state.sensitiveInput && !sensitive ? "" : undefined, preserve: !(state.sensitiveInput && !sensitive) });
        state.sensitiveInput = sensitive;
    });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });

    function revealDashboard() {
        document.querySelector("[data-dashboard-app]")?.classList.remove("hidden");
        document.querySelector("[data-dashboard-gate]")?.classList.add("hidden");
    }

    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => {
        const user = response?.data || response;
        if (user.role !== "system_admin") { window.location.assign(user.role === "content_admin" ? "/workspace" : "/"); return; }
        revealDashboard();
        const name = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.email || "JST Admin";
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = "System administrator"; });
        const workspace = document.querySelector("[data-workspace-label]");
        if (workspace) workspace.textContent = "System administration";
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

export function initPlatformSettings() {
    const root = document.querySelector("[data-platform-settings-page]");
    if (root) initialize(root);
}

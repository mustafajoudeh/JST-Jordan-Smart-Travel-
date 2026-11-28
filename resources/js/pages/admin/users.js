import { apiRequest, clearSession, getToken } from "../../api/client";
import "../../../css/pages/admin/users.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const roleLabels = {
    system_admin: "System administrator",
    content_admin: "Content administrator",
    provider: "Provider",
    traveler: "Traveler",
};

function text(root, selector, value) {
    const element = root.querySelector(selector);
    if (element) element.textContent = value ?? "";
}

function formatDate(value) {
    if (!value) return "—";
    const date = new Date(value);
    return Number.isNaN(date.getTime()) ? "—" : dateFormat.format(date);
}

function fullName(record) {
    return [record.first_name, record.last_name].filter(Boolean).join(" ").trim() || record.email || "Unnamed user";
}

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
    const state = {
        page: 1,
        perPage: 10,
        lastPage: 1,
        search: "",
        role: "all",
        status: "all",
        records: new Map(),
        record: null,
        currentUser: null,
        busy: false,
        abort: null,
        debounce: 0,
        detailRequest: 0,
        restoreFocus: null,
    };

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
        text(root, "[data-state-text]", message);
        root.querySelector("[data-retry]").hidden = !retry;
        stateElement.classList.toggle("is-error", error);
        stateElement.querySelector(".users-spinner").hidden = error;
    }

    function render(records) {
        rows.replaceChildren();
        state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = template.content.firstElementChild.cloneNode(true);
            row.dataset.recordId = String(record.id);
            row.querySelector("[data-name]").textContent = fullName(record);
            row.querySelector("[data-email]").textContent = record.email || "—";
            row.querySelector("[data-created]").textContent = formatDate(record.created_at);
            const roleBadge = row.querySelector("[data-role-badge]");
            roleBadge.textContent = roleLabels[record.role] || record.role || "Unknown";
            roleBadge.classList.toggle("is-admin", ["system_admin", "content_admin"].includes(record.role));
            roleBadge.classList.toggle("is-provider", record.role === "provider");
            roleBadge.classList.toggle("is-traveler", record.role === "traveler");
            const statusBadge = row.querySelector("[data-status-badge]");
            statusBadge.textContent = record.is_active ? "Active" : "Inactive";
            statusBadge.classList.toggle("is-active", Boolean(record.is_active));
            statusBadge.classList.toggle("is-inactive", !record.is_active);
            const action = row.querySelector("[data-toggle-status]");
            action.textContent = record.is_active ? "Deactivate" : "Activate";
            action.classList.toggle("is-deactivate", Boolean(record.is_active));
            rows.append(row);
        });
        stateElement.hidden = records.length > 0;
        stateElement.classList.remove("is-error");
        stateElement.querySelector(".users-spinner").hidden = true;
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
        text(root, "[data-page-summary]", `Showing ${numberFormat.format(Number(meta.from || 0))}–${numberFormat.format(Number(meta.to || 0))} of ${numberFormat.format(total)}`);
        text(root, "[data-page-label]", `Page ${state.page} of ${state.lastPage}`);
        root.querySelector("[data-previous]").disabled = state.page <= 1;
        root.querySelector("[data-next]").disabled = state.page >= state.lastPage;
        pagination.hidden = false;
    }

    function queryString() {
        const params = new URLSearchParams({
            page: String(state.page),
            per_page: String(state.perPage),
            role: state.role,
            status: state.status,
        });
        if (state.search) params.set("search", state.search);
        return params.toString();
    }

    async function load() {
        state.abort?.abort();
        const controller = new AbortController();
        state.abort = controller;
        setListState("Loading users…");
        try {
            const response = await apiRequest(`/admin/users?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : [];
            render(records);
            renderPagination(response?.meta || {});
            if (!records.length) {
                text(root, "[data-state-text]", state.search || state.role !== "all" || state.status !== "all" ? "No users match these filters." : "No user accounts are available.");
            }
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load users.", { error: true, retry: true });
        } finally {
            if (state.abort === controller) state.abort = null;
        }
    }

    function clearDetails() {
        ["email", "phone", "role", "status", "country", "created", "preferences"].forEach((field) => text(root, `[data-detail-${field}]`, "—"));
    }

    function preferenceSummary(record) {
        const values = [
            record.budget_level && `${record.budget_level} budget`,
            record.trip_pace && `${record.trip_pace} pace`,
            record.group_type && record.group_type.replaceAll("_", " "),
            record.activity_level && `${record.activity_level} activity`,
        ].filter(Boolean);
        return values.length ? values.join(" · ") : "No preferences provided";
    }

    async function showDetails(id) {
        state.restoreFocus = document.activeElement;
        state.record = null;
        const requestId = ++state.detailRequest;
        root.querySelector("[data-open-status]").disabled = true;
        root.querySelector("[data-details-message]").hidden = true;
        clearDetails();
        text(root, "[data-detail-title]", "Loading account…");
        detailsDialog.showModal();
        try {
            const response = await apiRequest(`/admin/users/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const record = response?.data || response;
            state.record = record;
            text(root, "[data-detail-title]", fullName(record));
            text(root, "[data-detail-email]", record.email || "—");
            text(root, "[data-detail-phone]", record.phone || "Not provided");
            text(root, "[data-detail-role]", roleLabels[record.role] || record.role || "Unknown");
            text(root, "[data-detail-status]", record.is_active ? "Active" : "Inactive");
            text(root, "[data-detail-country]", record.country_code || "Not provided");
            text(root, "[data-detail-created]", formatDate(record.created_at));
            text(root, "[data-detail-preferences]", preferenceSummary(record));
            root.querySelector("[data-open-status]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            text(root, "[data-detail-title]", "Account details unavailable");
            const message = root.querySelector("[data-details-message]");
            message.textContent = error.message || "We could not load this account.";
            message.hidden = false;
        }
    }

    function openStatus(record) {
        state.restoreFocus = document.activeElement;
        state.record = record;
        const active = Boolean(record.is_active);
        const nextStatus = active ? "Inactive" : "Active";
        text(root, "[data-status-title]", `${active ? "Deactivate" : "Activate"} account`);
        text(root, "[data-status-name]", fullName(record));
        text(root, "[data-status-current]", active ? "Active" : "Inactive");
        text(root, "[data-status-target-label]", nextStatus);
        text(root, "[data-status-impact]", active
            ? String(record.id) === String(state.currentUser?.id)
                ? "This is your own account. Deactivation will revoke your active access tokens, including this session."
                : "This user will no longer be able to sign in. Their existing access tokens will be revoked."
            : "This user will be able to sign in again with their existing account credentials.");
        root.querySelector("[data-status-error]").textContent = "";
        const message = root.querySelector("[data-status-message]");
        message.textContent = "";
        message.hidden = true;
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
        const record = state.record;
        const targetActive = !Boolean(record.is_active);
        const button = root.querySelector("[data-confirm-status]");
        const initialLabel = button.textContent;
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        button.textContent = targetActive ? "Activating…" : "Deactivating…";
        root.querySelector("[data-status-error]").textContent = "";
        const message = root.querySelector("[data-status-message]");
        message.textContent = "";
        message.hidden = true;
        try {
            await apiRequest(`/admin/users/${encodeURIComponent(record.id)}/status`, {
                method: "PATCH",
                body: { is_active: targetActive },
                authenticated: true,
            });
            state.busy = false;
            statusDialog.close();
            feedback(`${fullName(record)} ${targetActive ? "activated" : "deactivated"}.`);
            await load();
        } catch (error) {
            if (error.status === 422 && error.errors?.is_active) {
                root.querySelector("[data-status-error]").textContent = Array.isArray(error.errors.is_active) ? error.errors.is_active[0] : String(error.errors.is_active);
            } else {
                message.textContent = error.message || "We could not change this account status.";
                message.hidden = false;
            }
        } finally {
            state.busy = false;
            button.disabled = false;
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
        if (button.matches("[data-view], [data-toggle-status]")) {
            const row = button.closest("tr[data-record-id]");
            const record = state.records.get(row?.dataset.recordId);
            if (!record) return;
            if (button.matches("[data-view]")) showDetails(record.id);
            if (button.matches("[data-toggle-status]")) openStatus(record);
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
    root.querySelector("[data-role]").addEventListener("change", (event) => { state.role = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-status]").addEventListener("change", (event) => { state.status = event.target.value; state.page = 1; load(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });

    function revealDashboard() {
        document.querySelector("[data-dashboard-app]")?.classList.remove("hidden");
        document.querySelector("[data-dashboard-gate]")?.classList.add("hidden");
    }

    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => {
        const user = response?.data || response;
        if (user.role !== "system_admin") {
            window.location.assign(user.role === "provider" ? "/workspace" : "/");
            return;
        }
        state.currentUser = user;
        revealDashboard();
        const name = fullName(user);
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = "System administrator"; });
        const workspace = document.querySelector("[data-workspace-label]");
        if (workspace) workspace.textContent = "System administration";
        document.querySelectorAll("[data-system-admin-only]").forEach((element) => { element.hidden = false; });
        document.querySelectorAll("[data-system-admin-group]").forEach((element) => { element.hidden = false; });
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

export function initUsers() {
    const root = document.querySelector("[data-users-page]");
    if (root) initialize(root);
}

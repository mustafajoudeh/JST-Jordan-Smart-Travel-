import { apiRequest, clearSession, getToken } from "../../api/client";
import "../../../css/pages/admin/providers.css";

const numberFormat = new Intl.NumberFormat("en-JO");
const dateFormat = new Intl.DateTimeFormat("en-JO", { dateStyle: "medium", timeZone: "Asia/Amman" });
const verificationLabels = { unverified: "Unverified", verified: "Verified" };
const businessLabels = { pending: "Pending", approved: "Approved", rejected: "Rejected", inactive: "Inactive" };
const typeLabels = { company: "Company", guide: "Guide" };

function text(root, selector, value) {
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
    const template = root.querySelector("[data-row-template]");
    const tableWrap = root.querySelector("[data-table-wrap]");
    const stateElement = root.querySelector("[data-state]");
    const pagination = root.querySelector("[data-pagination]");
    const detailsDialog = root.querySelector("[data-details-dialog]");
    const verificationDialog = root.querySelector("[data-verification-dialog]");
    const state = {
        page: 1,
        perPage: 10,
        lastPage: 1,
        search: "",
        verification: "all",
        businessStatus: "all",
        governorateId: "",
        categoryId: "",
        sort: "created_at",
        direction: "desc",
        records: new Map(),
        provider: null,
        busy: false,
        abort: null,
        debounce: 0,
        detailRequest: 0,
        returnToDetails: false,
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
        stateElement.querySelector(".providers-spinner").hidden = error;
    }

    function render(records) {
        rows.replaceChildren();
        state.records = new Map(records.map((record) => [String(record.id), record]));
        records.forEach((record) => {
            const row = template.content.firstElementChild.cloneNode(true);
            row.dataset.recordId = String(record.id);
            row.querySelector("[data-provider-name]").textContent = record.display_name || "Unnamed provider";
            row.querySelector("[data-provider-type]").textContent = typeLabels[record.provider_type] || record.provider_type || "—";
            row.querySelector("[data-user-name]").textContent = record.user?.name || "No linked account";
            row.querySelector("[data-user-email]").textContent = record.user?.email || "—";
            row.querySelector("[data-contact]").textContent = record.contact?.email || record.contact?.phone || "—";
            row.querySelector("[data-governorate]").textContent = record.governorate?.name || "—";
            row.querySelector("[data-category]").textContent = record.category?.name || "No category";
            row.querySelector("[data-created]").textContent = formatDate(record.created_at);

            const verificationBadge = row.querySelector("[data-verification-badge]");
            verificationBadge.textContent = verificationLabels[record.verification_status] || "Unknown";
            verificationBadge.classList.toggle("is-verified", record.verification_status === "verified");
            verificationBadge.classList.toggle("is-unverified", record.verification_status === "unverified");

            const businessBadge = row.querySelector("[data-business-badge]");
            businessBadge.textContent = businessLabels[record.business_status] || record.business_status || "Unknown";
            businessBadge.classList.toggle("is-approved", record.business_status === "approved");
            businessBadge.classList.toggle("is-pending", record.business_status === "pending");
            businessBadge.classList.toggle("is-rejected", record.business_status === "rejected");
            businessBadge.classList.toggle("is-inactive", record.business_status === "inactive");

            const accountBadge = row.querySelector("[data-account-badge]");
            accountBadge.textContent = record.user ? record.user.is_active ? "Active" : "Inactive" : "Unavailable";
            accountBadge.classList.toggle("is-account-active", Boolean(record.user?.is_active));
            accountBadge.classList.toggle("is-account-inactive", Boolean(record.user) && !record.user.is_active);
            rows.append(row);
        });
        stateElement.hidden = records.length > 0;
        stateElement.classList.remove("is-error");
        stateElement.querySelector(".providers-spinner").hidden = true;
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
            verification_status: state.verification,
            business_status: state.businessStatus,
            sort: state.sort,
            direction: state.direction,
        });
        if (state.search) params.set("search", state.search);
        if (state.governorateId) params.set("governorate_id", state.governorateId);
        if (state.categoryId) params.set("category_id", state.categoryId);
        return params.toString();
    }

    async function load() {
        state.abort?.abort();
        const controller = new AbortController();
        state.abort = controller;
        setListState("Loading providers…");
        try {
            const response = await apiRequest(`/admin/providers?${queryString()}`, { authenticated: true, signal: controller.signal });
            if (controller.signal.aborted) return;
            const records = Array.isArray(response?.data) ? response.data : [];
            render(records);
            renderPagination(response?.meta || {});
            if (!records.length) {
                const filtered = state.search || state.verification !== "all" || state.businessStatus !== "all" || state.governorateId || state.categoryId;
                text(root, "[data-state-text]", filtered ? "No providers match these filters." : "No providers are available.");
            }
        } catch (error) {
            if (error.name === "AbortError") return;
            setListState(error.message || "We could not load providers.", { error: true, retry: true });
        } finally {
            if (state.abort === controller) state.abort = null;
        }
    }

    async function loadFilterOptions() {
        const requests = await Promise.allSettled([
            apiRequest("/admin/governorates?per_page=50&sort=name&direction=asc", { authenticated: true }),
            apiRequest("/admin/categories?per_page=50&sort=name&direction=asc", { authenticated: true }),
        ]);
        let failed = false;
        requests.forEach((result, index) => {
            const select = root.querySelector(index === 0 ? "[data-governorate]" : "[data-category]");
            if (result.status === "rejected") {
                failed = true;
                select.disabled = true;
                return;
            }
            (Array.isArray(result.value?.data) ? result.value.data : []).forEach((record) => select.add(new Option(record.name, String(record.id))));
        });
        if (failed) feedback("Some location filters could not be loaded. Other provider filters are still available.", true);
    }

    function clearDetails() {
        ["type", "user", "user-email", "user-status", "verification", "business", "email", "phone", "website", "governorate", "category", "address", "languages", "specializations", "services", "created", "description"].forEach((field) => text(root, `[data-detail-${field}]`, "—"));
    }

    function listText(values) {
        return Array.isArray(values) && values.length ? values.join(" · ") : "—";
    }

    async function showDetails(id) {
        state.restoreFocus = document.activeElement;
        state.provider = null;
        const requestId = ++state.detailRequest;
        root.querySelector("[data-open-verification]").disabled = true;
        root.querySelector("[data-details-message]").hidden = true;
        clearDetails();
        text(root, "[data-detail-title]", "Loading provider…");
        detailsDialog.showModal();
        try {
            const response = await apiRequest(`/admin/providers/${encodeURIComponent(id)}`, { authenticated: true });
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            const provider = response?.data || response;
            state.provider = provider;
            text(root, "[data-detail-title]", provider.display_name || "Provider details");
            text(root, "[data-detail-type]", typeLabels[provider.provider_type] || provider.provider_type || "—");
            text(root, "[data-detail-user]", provider.user?.name || "No linked account");
            text(root, "[data-detail-user-email]", provider.user?.email || "—");
            text(root, "[data-detail-user-status]", provider.user ? provider.user.is_active ? "Active" : "Inactive" : "Unavailable");
            text(root, "[data-detail-verification]", verificationLabels[provider.verification_status] || provider.verification_status || "—");
            text(root, "[data-detail-business]", businessLabels[provider.business_status] || provider.business_status || "—");
            text(root, "[data-detail-email]", provider.contact?.email || "—");
            text(root, "[data-detail-phone]", provider.contact?.phone || "—");
            text(root, "[data-detail-website]", provider.contact?.website || "—");
            text(root, "[data-detail-governorate]", provider.governorate?.name || "—");
            text(root, "[data-detail-category]", provider.category?.name || "—");
            text(root, "[data-detail-address]", provider.address || "—");
            text(root, "[data-detail-languages]", listText(provider.languages));
            text(root, "[data-detail-specializations]", listText(provider.specializations));
            text(root, "[data-detail-services]", numberFormat.format(provider.related_counts?.services || 0));
            text(root, "[data-detail-created]", formatDate(provider.created_at));
            text(root, "[data-detail-description]", provider.description || "No provider description was supplied.");
            root.querySelector("[data-open-verification]").disabled = false;
        } catch (error) {
            if (requestId !== state.detailRequest || !detailsDialog.open) return;
            text(root, "[data-detail-title]", "Provider details unavailable");
            const message = root.querySelector("[data-details-message]");
            message.textContent = error.message || "We could not load this provider.";
            message.hidden = false;
        }
    }

    function openVerification(provider, fromDetails = false) {
        state.restoreFocus = document.activeElement;
        state.provider = provider;
        state.returnToDetails = fromDetails;
        const current = provider.verification_status;
        const target = current === "verified" ? "unverified" : "verified";
        text(root, "[data-verification-title]", `Update verification · ${provider.display_name}`);
        text(root, "[data-verification-name]", provider.display_name);
        text(root, "[data-verification-current]", verificationLabels[current] || current);
        const select = root.querySelector("[data-verification-target]");
        select.value = target;
        select.disabled = false;
        root.querySelector("[data-verification-error]").textContent = "";
        const message = root.querySelector("[data-verification-message]");
        message.textContent = "";
        message.hidden = true;
        text(root, "[data-verification-impact]", target === "verified"
            ? "This records that the provider's submitted information has been verified. Business approval and account access are unchanged."
            : "This removes the provider's verified designation. Business status and the linked user account remain unchanged.");
        verificationDialog.showModal();
    }

    function close(dialog) {
        if (state.busy || !dialog.open) return;
        if (dialog === detailsDialog) state.detailRequest += 1;
        dialog.close();
        state.restoreFocus?.focus?.();
    }

    async function submitVerification(event) {
        event.preventDefault();
        if (state.busy || !state.provider) return;
        const provider = state.provider;
        const target = root.querySelector("[data-verification-target]").value;
        const button = root.querySelector("[data-confirm-verification]");
        const initialLabel = button.textContent;
        state.busy = true;
        button.disabled = true;
        button.setAttribute("aria-busy", "true");
        button.textContent = "Saving…";
        root.querySelector("[data-verification-error]").textContent = "";
        const message = root.querySelector("[data-verification-message]");
        message.textContent = "";
        message.hidden = true;
        try {
            const response = await apiRequest(`/admin/providers/${encodeURIComponent(provider.id)}/verification-status`, {
                method: "PATCH",
                body: { verification_status: target },
                authenticated: true,
            });
            state.provider = response?.data || response;
            state.busy = false;
            verificationDialog.close();
            feedback(`${provider.display_name} marked ${verificationLabels[target].toLowerCase()}.`);
            await load();
            if (state.returnToDetails) await showDetails(provider.id);
            state.returnToDetails = false;
        } catch (error) {
            if (error.status === 422 && error.errors?.verification_status) {
                text(root, "[data-verification-error]", Array.isArray(error.errors.verification_status) ? error.errors.verification_status[0] : String(error.errors.verification_status));
                root.querySelector("[data-verification-target]").setAttribute("aria-invalid", "true");
            } else {
                message.textContent = error.message || "We could not update provider verification.";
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
        if (button.matches("[data-close-verification]")) close(verificationDialog);
        if (button.matches("[data-open-verification]") && state.provider) { detailsDialog.close(); openVerification(state.provider, true); }
        if (button.matches("[data-sort]")) {
            const sort = button.dataset.sort;
            state.direction = state.sort === sort && state.direction === "asc" ? "desc" : "asc";
            state.sort = sort;
            state.page = 1;
            load();
            return;
        }
        if (button.matches("[data-view], [data-update-verification]")) {
            const row = button.closest("tr[data-record-id]");
            const provider = state.records.get(row?.dataset.recordId);
            if (!provider) return;
            if (button.matches("[data-view]")) showDetails(provider.id);
            if (button.matches("[data-update-verification]")) openVerification(provider);
        }
    });
    root.querySelector("[data-verification-form]").addEventListener("submit", submitVerification);
    root.querySelector("[data-verification-target]").addEventListener("change", () => {
        root.querySelector("[data-verification-error]").textContent = "";
        root.querySelector("[data-verification-target]").removeAttribute("aria-invalid");
    });
    root.querySelectorAll("dialog").forEach((dialog) => {
        dialog.addEventListener("cancel", (event) => { if (state.busy) event.preventDefault(); });
        dialog.addEventListener("click", (event) => { if (event.target === dialog) close(dialog); });
    });
    root.querySelector("[data-search]").addEventListener("input", (event) => {
        window.clearTimeout(state.debounce);
        state.debounce = window.setTimeout(() => { state.search = event.target.value.trim(); state.page = 1; load(); }, 280);
    });
    root.querySelector("[data-verification]").addEventListener("change", (event) => { state.verification = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-business-status]").addEventListener("change", (event) => { state.businessStatus = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-governorate]").addEventListener("change", (event) => { state.governorateId = event.target.value; state.page = 1; load(); });
    root.querySelector("[data-category]").addEventListener("change", (event) => { state.categoryId = event.target.value; state.page = 1; load(); });
    window.addEventListener("jst:unauthorized", () => window.location.assign("/login"), { once: true });

    function revealDashboard() {
        document.querySelector("[data-dashboard-app]")?.classList.remove("hidden");
        document.querySelector("[data-dashboard-gate]")?.classList.add("hidden");
    }

    if (!getToken()) { window.location.assign("/login"); return; }
    apiRequest("/user", { authenticated: true }).then((response) => {
        const user = response?.data || response;
        if (user.role !== "system_admin") { window.location.assign(user.role === "provider" ? "/workspace" : "/"); return; }
        revealDashboard();
        const name = [user.first_name, user.last_name].filter(Boolean).join(" ") || user.email || "JST Admin";
        document.querySelectorAll("[data-user-name]").forEach((element) => { element.textContent = name; });
        document.querySelectorAll("[data-user-initial]").forEach((element) => { element.textContent = name.trim().charAt(0).toLocaleUpperCase() || "J"; });
        document.querySelectorAll("[data-user-role]").forEach((element) => { element.textContent = "System administrator"; });
        const workspace = document.querySelector("[data-workspace-label]");
        if (workspace) workspace.textContent = "System administration";
        document.querySelectorAll("[data-system-admin-only], [data-system-admin-group]").forEach((element) => { element.hidden = false; });
        load();
        loadFilterOptions();
    }).catch((error) => {
        revealDashboard();
        setListState(error.message || "We could not confirm your JST account.", { error: true, retry: true });
    });

    document.querySelectorAll("[data-logout]").forEach((button) => {
        button.addEventListener("click", async () => {
            try { await apiRequest("/logout", { method: "POST", authenticated: true }); } catch { clearSession(); }
            clearSession();
            window.location.assign("/");
        });
    });
}

export function initProviders() {
    const root = document.querySelector("[data-providers-page]");
    if (root) initialize(root);
}

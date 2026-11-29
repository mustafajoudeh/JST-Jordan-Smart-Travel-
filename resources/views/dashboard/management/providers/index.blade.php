@extends('layouts.dashboard')

@section('title', 'Providers | JST')
@section('page', 'admin-providers')

@section('dashboard-content')
    <section class="providers-page" data-providers-page>
        <header class="providers-heading">
            <div>
                <p class="providers-eyebrow">Provider management</p>
                <h1>Providers</h1>
                <p class="providers-intro">Review provider profiles and manage verification.</p>
            </div>
        </header>
        <div class="providers-toolbar">
            <label class="providers-search"><span class="sr-only">Search providers</span><input type="search" class="text-input" data-search placeholder="Search providers or contacts" autocomplete="off"></label>
            <label class="providers-filter"><span class="sr-only">Filter by verification</span><select class="text-input" data-verification>
                <option value="all">All verification states</option>
                <option value="unverified">Unverified</option>
                <option value="verified">Verified</option>
            </select></label>
            <label class="providers-filter"><span class="sr-only">Filter by provider business status</span><select class="text-input" data-business-status>
                <option value="all">All business statuses</option>
                <option value="pending">Pending</option>
                <option value="approved">Approved</option>
                <option value="rejected">Rejected</option>
                <option value="inactive">Inactive</option>
            </select></label>
            <label class="providers-filter"><span class="sr-only">Filter by governorate</span><select class="text-input" data-governorate>
                <option value="">All governorates</option>
            </select></label>
            <label class="providers-filter"><span class="sr-only">Filter by category</span><select class="text-input" data-category>
                <option value="">All categories</option>
            </select></label>
        </div>
        <p class="providers-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="providers-table-card" aria-label="Providers">
            <div class="providers-table-wrap" data-table-wrap>
                <table class="providers-table">
                    <thead><tr>
                        <th scope="col"><button type="button" data-sort="display_name">Provider <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Account</th>
                        <th scope="col">Contact</th>
                        <th scope="col">Location / category</th>
                        <th scope="col"><button type="button" data-sort="verification_status">Verification <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="status">Business status <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Account status</th>
                        <th scope="col"><button type="button" data-sort="created_at">Registered <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="providers-state" data-state role="status" aria-live="polite"><span class="providers-spinner" aria-hidden="true"></span><span data-state-text>Loading providers…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="providers-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="providers-dialog" data-details-dialog aria-labelledby="provider-details-title">
            <header class="providers-dialog-head"><div><p>Provider details</p><h2 id="provider-details-title" data-detail-title></h2></div><button type="button" class="providers-close" data-close-details aria-label="Close details">×</button></header>
            <div class="providers-dialog-body">
                <p class="providers-dialog-message" data-details-message role="status" aria-live="polite" hidden></p>
                <dl class="providers-details-grid">
                    <div><dt>Provider type</dt><dd data-detail-type></dd></div>
                    <div><dt>Account name</dt><dd data-detail-user></dd></div>
                    <div><dt>Account email</dt><dd data-detail-user-email></dd></div>
                    <div><dt>User account</dt><dd data-detail-user-status></dd></div>
                    <div><dt>Verification</dt><dd data-detail-verification></dd></div>
                    <div><dt>Business status</dt><dd data-detail-business></dd></div>
                    <div><dt>Contact email</dt><dd data-detail-email></dd></div>
                    <div><dt>Contact phone</dt><dd data-detail-phone></dd></div>
                    <div><dt>Website</dt><dd data-detail-website></dd></div>
                    <div><dt>Governorate</dt><dd data-detail-governorate></dd></div>
                    <div><dt>Category</dt><dd data-detail-category></dd></div>
                    <div><dt>Address</dt><dd data-detail-address></dd></div>
                    <div><dt>Languages</dt><dd data-detail-languages></dd></div>
                    <div><dt>Specializations</dt><dd data-detail-specializations></dd></div>
                    <div><dt>Services</dt><dd data-detail-services></dd></div>
                    <div><dt>Registered</dt><dd data-detail-created></dd></div>
                    <div class="providers-detail-wide"><dt>Profile description</dt><dd data-detail-description></dd></div>
                </dl>
            </div>
            <footer class="providers-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--primary" data-open-verification disabled>Update verification</button></footer>
        </dialog>
        <dialog class="providers-dialog providers-dialog--verification" data-verification-dialog aria-labelledby="provider-verification-title">
            <form data-verification-form method="dialog" novalidate>
                <header class="providers-dialog-head"><div><p>Verification review</p><h2 id="provider-verification-title" data-verification-title>Update provider verification</h2></div><button type="button" class="providers-close" data-close-verification aria-label="Close verification dialog">×</button></header>
                <div class="providers-dialog-body">
                    <dl class="providers-status-summary"><div><dt>Provider</dt><dd data-verification-name></dd></div><div><dt>Current verification</dt><dd data-verification-current></dd></div></dl>
                    <div class="providers-field"><label for="provider-verification-target">Verification status</label><select id="provider-verification-target" class="text-input" name="verification_status" data-verification-target required><option value="unverified">Unverified</option><option value="verified">Verified</option></select><p class="providers-field-error" data-verification-error></p></div>
                    <p class="providers-status-impact" data-verification-impact></p>
                    <p class="providers-dialog-message" data-verification-message role="alert" hidden></p>
                </div>
                <footer class="providers-dialog-actions"><button type="button" class="button button--outline" data-close-verification>Cancel</button><button type="submit" class="button button--primary" data-confirm-verification>Confirm verification change</button></footer>
            </form>
        </dialog>
        <template data-row-template><tr>
            <td><div class="providers-name-cell"><strong data-provider-name></strong><span data-provider-type></span></div></td>
            <td><div class="providers-name-cell"><strong data-user-name></strong><span data-user-email></span></div></td>
            <td data-contact></td>
            <td><div class="providers-name-cell"><strong data-governorate></strong><span data-category></span></div></td>
            <td><span class="providers-badge providers-verification" data-verification-badge></span></td>
            <td><span class="providers-badge providers-business" data-business-badge></span></td>
            <td><span class="providers-badge providers-account" data-account-badge></span></td>
            <td data-created></td>
            <td><div class="providers-row-actions"><button type="button" data-view>View</button><button type="button" data-update-verification>Update verification</button></div></td>
        </tr></template>
    </section>
@endsection

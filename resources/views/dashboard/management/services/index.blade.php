@extends('layouts.dashboard')

@section('title', 'Services | JST')
@section('page', 'admin-services')

@section('dashboard-content')
    <section class="services-page" data-services-page>
        <header class="services-heading">
            <div>
                <p class="services-eyebrow">Provider management</p>
                <h1>Services</h1>
                <p class="services-intro">Review provider offerings and manage service status.</p>
            </div>
        </header>
        <div class="services-toolbar">
            <label class="services-search"><span class="sr-only">Search services</span><input type="search" class="text-input" data-search placeholder="Search services, providers, places" autocomplete="off"></label>
            <label class="services-filter"><span class="sr-only">Filter by status</span><select class="text-input" data-status>
                <option value="all">All statuses</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="inactive">Inactive</option>
            </select></label>
            <label class="services-filter"><span class="sr-only">Filter by provider</span><select class="text-input" data-provider-filter><option value="">All providers</option></select></label>
            <label class="services-filter"><span class="sr-only">Filter by destination</span><select class="text-input" data-destination-filter><option value="">All destinations</option></select></label>
            <label class="services-filter"><span class="sr-only">Filter by category</span><select class="text-input" data-category-filter><option value="">All categories</option></select></label>
        </div>
        <p class="services-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="services-table-card" aria-label="Services">
            <div class="services-table-wrap" data-table-wrap>
                <table class="services-table">
                    <thead><tr>
                        <th scope="col"><button type="button" data-sort="name">Service <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Provider</th><th scope="col">Destination / category</th>
                        <th scope="col"><button type="button" data-sort="price">Price <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="status">Status <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Bookings</th><th scope="col"><button type="button" data-sort="created_at">Created <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="services-state" data-state role="status" aria-live="polite"><span class="services-spinner" aria-hidden="true"></span><span data-state-text>Loading services…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="services-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="services-dialog" data-details-dialog aria-labelledby="service-details-title">
            <header class="services-dialog-head"><div><p>Service details</p><h2 id="service-details-title" data-detail-title></h2></div><button type="button" class="services-close" data-close-details aria-label="Close details">×</button></header>
            <div class="services-dialog-body">
                <p class="services-dialog-message" data-details-message role="status" aria-live="polite" hidden></p>
                <dl class="services-details-grid">
                    <div><dt>Provider</dt><dd data-detail-provider></dd></div><div><dt>Provider verification</dt><dd data-detail-verification></dd></div><div><dt>Provider business status</dt><dd data-detail-business></dd></div>
                    <div><dt>Destination</dt><dd data-detail-destination></dd></div><div><dt>Category</dt><dd data-detail-category></dd></div><div><dt>Service status</dt><dd data-detail-status></dd></div>
                    <div><dt>Price</dt><dd data-detail-price></dd></div><div><dt>Duration</dt><dd data-detail-duration></dd></div><div><dt>Booking enabled</dt><dd data-detail-booking></dd></div>
                    <div><dt>Maximum participants</dt><dd data-detail-participants></dd></div><div><dt>Daily capacity</dt><dd data-detail-capacity></dd></div><div><dt>Created</dt><dd data-detail-created></dd></div>
                    <div><dt>Bookings</dt><dd data-detail-bookings></dd></div><div><dt>Favorites</dt><dd data-detail-favorites></dd></div><div><dt>Trip plans</dt><dd data-detail-trips></dd></div>
                    <div class="services-detail-wide"><dt>Description</dt><dd data-detail-description></dd></div>
                </dl>
                <p class="services-status-impact">Changing service status updates this service only. Provider verification, provider business status, account access, and existing bookings are unchanged.</p>
            </div>
            <footer class="services-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--primary" data-open-status disabled>Update status</button></footer>
        </dialog>
        <dialog class="services-dialog services-dialog--status" data-status-dialog aria-labelledby="service-status-title">
            <form data-status-form method="dialog" novalidate>
                <header class="services-dialog-head"><div><p>Service review</p><h2 id="service-status-title" data-status-title>Update service status</h2></div><button type="button" class="services-close" data-close-status aria-label="Close status dialog">×</button></header>
                <div class="services-dialog-body">
                    <dl class="services-status-summary"><div><dt>Service</dt><dd data-status-name></dd></div><div><dt>Current status</dt><dd data-status-current></dd></div></dl>
                    <div class="services-field"><label for="service-status-target">New status</label><select id="service-status-target" class="text-input" name="status" data-status-target required><option value="">Choose a status</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="inactive">Inactive</option></select><p class="services-field-error" data-status-error></p></div>
                    <p class="services-status-impact">Only the service status will change. Related provider, account, booking, favorite, and trip-plan records are not modified.</p><p class="services-dialog-message" data-status-message role="alert" hidden></p>
                </div>
                <footer class="services-dialog-actions"><button type="button" class="button button--outline" data-close-status>Cancel</button><button type="submit" class="button button--primary" data-confirm-status>Confirm status change</button></footer>
            </form>
        </dialog>
        <template data-row-template><tr>
            <td><div class="services-name-cell"><strong data-name></strong><span data-description></span></div></td><td data-provider></td>
            <td><div class="services-name-cell"><strong data-destination></strong><span data-category></span></div></td><td data-price></td>
            <td><span class="services-badge" data-status-badge></span></td><td data-bookings></td><td data-created></td>
            <td><div class="services-row-actions"><button type="button" data-view>View</button><button type="button" data-update-status>Update status</button></div></td>
        </tr></template>
    </section>
@endsection

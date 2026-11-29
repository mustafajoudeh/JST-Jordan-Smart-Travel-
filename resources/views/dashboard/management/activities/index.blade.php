@extends('layouts.dashboard')

@section('title', 'Activities | JST')
@section('page', 'admin-activities')

@section('dashboard-content')
    <section class="activities-page" data-activities-page>
        <header class="activities-heading">
            <div>
                <p class="activities-eyebrow">Content management</p>
                <h1>Activities</h1>
                <p class="activities-intro">Review things to do across Jordan and manage publication status.</p>
            </div>
        </header>
        <div class="activities-toolbar">
            <label class="activities-search"><span class="sr-only">Search activities</span><input type="search" class="text-input" data-search placeholder="Search activities or destinations" autocomplete="off"></label>
            <label class="activities-filter"><span class="sr-only">Filter by activity status</span><select class="text-input" data-status><option value="all">All statuses</option><option value="draft">Draft</option><option value="published">Published</option><option value="inactive">Inactive</option></select></label>
            <label class="activities-filter"><span class="sr-only">Filter by destination</span><select class="text-input" data-destination><option value="">All destinations</option></select></label>
            <label class="activities-filter"><span class="sr-only">Filter by category</span><select class="text-input" data-category><option value="">All categories</option></select></label>
        </div>
        <p class="activities-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="activities-table-card" aria-label="Activities">
            <div class="activities-table-wrap" data-table-wrap>
                <table class="activities-table">
                    <thead><tr>
                        <th scope="col"><button type="button" data-sort="name">Activity <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Destination</th><th scope="col">Category</th>
                        <th scope="col">Duration</th><th scope="col"><button type="button" data-sort="estimated_cost">Estimated cost <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="status">Status <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="created_at">Created <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="activities-state" data-state role="status" aria-live="polite"><span class="activities-spinner" aria-hidden="true"></span><span data-state-text>Loading activities…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="activities-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="activities-dialog" data-details-dialog aria-labelledby="activity-details-title">
            <header class="activities-dialog-head"><div><p>Activity details</p><h2 id="activity-details-title" data-detail-title></h2></div><button type="button" class="activities-close" data-close-details aria-label="Close details">×</button></header>
            <div class="activities-dialog-body">
                <p class="activities-dialog-message" data-details-message role="status" aria-live="polite" hidden></p>
                <dl class="activities-details-grid">
                    <div><dt>Destination</dt><dd data-detail-destination></dd></div><div><dt>Governorate</dt><dd data-detail-governorate></dd></div>
                    <div><dt>Activity status</dt><dd data-detail-status></dd></div><div><dt>Category</dt><dd data-detail-category></dd></div>
                    <div><dt>Category type</dt><dd data-detail-category-kind></dd></div><div><dt>Category active</dt><dd data-detail-category-active></dd></div>
                    <div><dt>Destination publication</dt><dd data-detail-destination-status></dd></div><div><dt>Duration</dt><dd data-detail-duration></dd></div>
                    <div><dt>Estimated cost</dt><dd data-detail-cost></dd></div><div><dt>Available times</dt><dd data-detail-times></dd></div>
                    <div><dt>Source type</dt><dd data-detail-source-type></dd></div><div><dt>Last verified</dt><dd data-detail-verified></dd></div>
                    <div><dt>Itinerary references</dt><dd data-detail-trip-items></dd></div><div><dt>Media attachments</dt><dd data-detail-media></dd></div>
                    <div><dt>Created</dt><dd data-detail-created></dd></div><div><dt>Last updated</dt><dd data-detail-updated></dd></div>
                    <div class="activities-detail-wide"><dt>Source</dt><dd data-detail-source-url></dd></div>
                    <div class="activities-detail-wide"><dt>Description</dt><dd data-detail-description></dd></div>
                </dl>
            </div>
            <footer class="activities-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--primary" data-open-status disabled>Update status</button></footer>
        </dialog>
        <dialog class="activities-dialog activities-dialog--status" data-status-dialog aria-labelledby="activity-status-title">
            <form data-status-form method="dialog" novalidate>
                <header class="activities-dialog-head"><div><p>Activity publication</p><h2 id="activity-status-title" data-status-title>Update activity status</h2></div><button type="button" class="activities-close" data-close-status aria-label="Close status dialog">×</button></header>
                <div class="activities-dialog-body">
                    <dl class="activities-status-summary"><div><dt>Activity</dt><dd data-status-name></dd></div><div><dt>Current status</dt><dd data-status-current></dd></div></dl>
                    <div class="activities-field"><label for="activity-status-target">New status</label><select id="activity-status-target" class="text-input" name="status" data-status-target required><option value="">Choose a status</option><option value="draft">Draft</option><option value="published">Published</option><option value="inactive">Inactive</option></select><p class="activities-field-error" data-status-error></p></div>
                    <p class="activities-status-impact">This updates the Activity status only. Destination publication, category status, and existing itinerary items remain unchanged.</p>
                    <p class="activities-dialog-message" data-status-message role="alert" hidden></p>
                </div>
                <footer class="activities-dialog-actions"><button type="button" class="button button--outline" data-close-status>Cancel</button><button type="submit" class="button button--primary" data-confirm-status>Confirm status change</button></footer>
            </form>
        </dialog>
        <template data-row-template><tr>
            <td><div class="activities-name-cell"><strong data-name></strong><span data-description></span></div></td>
            <td data-destination-name></td><td data-category-name></td><td data-duration></td><td data-cost></td>
            <td><span class="activities-badge" data-status-badge></span></td><td data-created></td>
            <td><div class="activities-row-actions"><button type="button" data-view>View</button><button type="button" data-update-status>Update status</button></div></td>
        </tr></template>
    </section>
@endsection

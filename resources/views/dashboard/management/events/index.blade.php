@extends('layouts.dashboard')

@section('title', 'Events | JST')
@section('page', 'admin-events')

@section('dashboard-content')
    <section class="events-page" data-events-page>
        <header class="events-heading">
            <div>
                <p class="events-eyebrow">Content management</p>
                <h1>Events</h1>
                <p class="events-intro">Review what is happening across Jordan and manage event publication.</p>
            </div>
        </header>
        <div class="events-toolbar">
            <label class="events-search"><span class="sr-only">Search events</span><input type="search" class="text-input" data-search placeholder="Search events, places, venues" autocomplete="off"></label>
            <label class="events-filter"><span class="sr-only">Filter by event status</span><select class="text-input" data-status><option value="all">All statuses</option><option value="draft">Draft</option><option value="published">Published</option><option value="inactive">Inactive</option></select></label>
            <label class="events-filter"><span class="sr-only">Filter by event type</span><select class="text-input" data-event-type>
                <option value="all">All event types</option><option value="cultural">Cultural</option><option value="festival">Festival</option><option value="exhibition">Exhibition</option><option value="food_art">Food &amp; art</option><option value="sports_entertainment">Sports &amp; entertainment</option><option value="national">National</option>
            </select></label>
            <label class="events-filter"><span class="sr-only">Filter by governorate</span><select class="text-input" data-governorate><option value="">All governorates</option></select></label>
            <label class="events-filter"><span class="sr-only">Filter by destination</span><select class="text-input" data-destination><option value="">All destinations</option></select></label>
            <label class="events-date-filter"><span class="sr-only">Events ending on or after</span><input type="date" class="text-input" data-date-from aria-label="Events ending on or after"></label>
            <label class="events-date-filter"><span class="sr-only">Events starting on or before</span><input type="date" class="text-input" data-date-to aria-label="Events starting on or before"></label>
        </div>
        <p class="events-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="events-table-card" aria-label="Events">
            <div class="events-table-wrap" data-table-wrap>
                <table class="events-table">
                    <thead><tr>
                        <th scope="col"><button type="button" data-sort="name">Event <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Destination / governorate</th><th scope="col">Type</th>
                        <th scope="col"><button type="button" data-sort="start_date">Event dates <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="status">Status <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="created_at">Created <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="events-state" data-state role="status" aria-live="polite"><span class="events-spinner" aria-hidden="true"></span><span data-state-text>Loading events…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="events-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="events-dialog" data-details-dialog aria-labelledby="event-details-title">
            <header class="events-dialog-head"><div><p>Event details</p><h2 id="event-details-title" data-detail-title></h2></div><button type="button" class="events-close" data-close-details aria-label="Close details">×</button></header>
            <div class="events-dialog-body">
                <p class="events-dialog-message" data-details-message role="status" aria-live="polite" hidden></p>
                <dl class="events-details-grid">
                    <div><dt>Type</dt><dd data-detail-type></dd></div><div><dt>Status</dt><dd data-detail-status></dd></div>
                    <div><dt>Dates</dt><dd data-detail-dates></dd></div><div><dt>Times</dt><dd data-detail-times></dd></div>
                    <div><dt>Destination</dt><dd data-detail-destination></dd></div><div><dt>Governorate</dt><dd data-detail-governorate></dd></div>
                    <div><dt>Venue</dt><dd data-detail-venue></dd></div><div><dt>Coordinates</dt><dd data-detail-coordinates></dd></div>
                    <div><dt>Source type</dt><dd data-detail-source-type></dd></div><div><dt>Source verified</dt><dd data-detail-verified></dd></div>
                    <div><dt>Trip plans</dt><dd data-detail-trip-items></dd></div><div><dt>Media items</dt><dd data-detail-media></dd></div>
                    <div><dt>Created</dt><dd data-detail-created></dd></div><div><dt>Last updated</dt><dd data-detail-updated></dd></div>
                    <div class="events-detail-wide"><dt>Source</dt><dd data-detail-source-url></dd></div>
                    <div class="events-detail-wide"><dt>Description</dt><dd data-detail-description></dd></div>
                </dl>
            </div>
            <footer class="events-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--primary" data-open-status disabled>Update status</button></footer>
        </dialog>
        <dialog class="events-dialog events-dialog--status" data-status-dialog aria-labelledby="event-status-title">
            <form data-status-form method="dialog" novalidate>
                <header class="events-dialog-head"><div><p>Event publication</p><h2 id="event-status-title" data-status-title>Update event status</h2></div><button type="button" class="events-close" data-close-status aria-label="Close status dialog">×</button></header>
                <div class="events-dialog-body">
                    <dl class="events-status-summary"><div><dt>Event</dt><dd data-status-name></dd></div><div><dt>Current status</dt><dd data-status-current></dd></div></dl>
                    <div class="events-field"><label for="event-status-target">New status</label><select id="event-status-target" class="text-input" name="status" data-status-target required><option value="">Choose a status</option><option value="draft">Draft</option><option value="published">Published</option><option value="inactive">Inactive</option></select><p class="events-field-error" data-status-error></p></div>
                    <p class="events-status-impact" data-status-impact></p><p class="events-dialog-message" data-status-message role="alert" hidden></p>
                </div>
                <footer class="events-dialog-actions"><button type="button" class="button button--outline" data-close-status>Cancel</button><button type="submit" class="button button--primary" data-confirm-status>Confirm status change</button></footer>
            </form>
        </dialog>
        <template data-row-template><tr>
            <td><div class="events-name-cell"><strong data-name></strong><span data-description></span></div></td>
            <td><div class="events-name-cell"><strong data-destination></strong><span data-governorate></span></div></td>
            <td data-type></td><td data-dates></td><td><span class="events-badge" data-status-badge></span></td><td data-created></td>
            <td><div class="events-row-actions"><button type="button" data-view>View</button><button type="button" data-update-status>Update status</button></div></td>
        </tr></template>
    </section>
@endsection

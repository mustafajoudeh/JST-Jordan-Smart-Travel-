@extends('layouts.dashboard')

@section('title', 'Experiences | JST')
@section('page', 'admin-experiences')

@section('dashboard-content')
    <section class="experiences-page" data-experiences-page>
        <header class="experiences-heading">
            <div>
                <p class="experiences-eyebrow">Content management</p>
                <h1>Experiences</h1>
                <p class="experiences-intro">Review traveler stories and manage their moderation status.</p>
            </div>
        </header>
        <div class="experiences-toolbar">
            <label class="experiences-search"><span class="sr-only">Search experiences</span><input type="search" class="text-input" data-search placeholder="Search stories or destinations" autocomplete="off"></label>
            <label class="experiences-filter"><span class="sr-only">Filter by moderation status</span><select class="text-input" data-status><option value="all">All statuses</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="hidden">Hidden</option></select></label>
            <label class="experiences-filter"><span class="sr-only">Filter by destination</span><select class="text-input" data-destination><option value="">All destinations</option></select></label>
        </div>
        <p class="experiences-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="experiences-table-card" aria-label="Experiences">
            <div class="experiences-table-wrap" data-table-wrap>
                <table class="experiences-table">
                    <thead><tr>
                        <th scope="col"><button type="button" data-sort="title">Experience <span aria-hidden="true">↕</span></button></th>
                        <th scope="col">Destination</th>
                        <th scope="col"><button type="button" data-sort="rating">Rating <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="status">Status <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><button type="button" data-sort="created_at">Submitted <span aria-hidden="true">↕</span></button></th>
                        <th scope="col"><span class="sr-only">Actions</span></th>
                    </tr></thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="experiences-state" data-state role="status" aria-live="polite"><span class="experiences-spinner" aria-hidden="true"></span><span data-state-text>Loading experiences…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="experiences-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="experiences-dialog" data-details-dialog aria-labelledby="experience-details-title">
            <header class="experiences-dialog-head"><div><p>Traveler story</p><h2 id="experience-details-title" data-detail-title></h2></div><button type="button" class="experiences-close" data-close-details aria-label="Close details">×</button></header>
            <div class="experiences-dialog-body">
                <p class="experiences-dialog-message" data-details-message role="status" aria-live="polite" hidden></p>
                <dl class="experiences-details-grid">
                    <div><dt>Destination</dt><dd data-detail-destination></dd></div><div><dt>Governorate</dt><dd data-detail-governorate></dd></div>
                    <div><dt>Rating</dt><dd data-detail-rating></dd></div><div><dt>Moderation status</dt><dd data-detail-status></dd></div>
                    <div><dt>Submitted</dt><dd data-detail-created></dd></div><div><dt>Last updated</dt><dd data-detail-updated></dd></div>
                    <div><dt>Favorites</dt><dd data-detail-favorites></dd></div><div><dt>Media attachments</dt><dd data-detail-media></dd></div>
                    <div class="experiences-detail-wide"><dt>Social link</dt><dd data-detail-social></dd></div>
                    <div class="experiences-detail-wide"><dt>Tags</dt><dd data-detail-tags></dd></div>
                    <div class="experiences-detail-wide"><dt>Story</dt><dd data-detail-body></dd></div>
                </dl>
            </div>
            <footer class="experiences-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--primary" data-open-status disabled>Update status</button></footer>
        </dialog>
        <dialog class="experiences-dialog experiences-dialog--status" data-status-dialog aria-labelledby="experience-status-title">
            <form data-status-form method="dialog" novalidate>
                <header class="experiences-dialog-head"><div><p>Experience moderation</p><h2 id="experience-status-title" data-status-title>Update experience status</h2></div><button type="button" class="experiences-close" data-close-status aria-label="Close status dialog">×</button></header>
                <div class="experiences-dialog-body">
                    <dl class="experiences-status-summary"><div><dt>Experience</dt><dd data-status-name></dd></div><div><dt>Current status</dt><dd data-status-current></dd></div></dl>
                    <div class="experiences-field"><label for="experience-status-target">New status</label><select id="experience-status-target" class="text-input" name="status" data-status-target required><option value="">Choose a status</option><option value="pending">Pending</option><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="hidden">Hidden</option></select><p class="experiences-field-error" data-status-error></p></div>
                    <p class="experiences-status-impact">This updates the Experience moderation status only. The traveler account, destination, and existing favorites or media are unchanged.</p>
                    <p class="experiences-dialog-message" data-status-message role="alert" hidden></p>
                </div>
                <footer class="experiences-dialog-actions"><button type="button" class="button button--outline" data-close-status>Cancel</button><button type="submit" class="button button--primary" data-confirm-status>Confirm status change</button></footer>
            </form>
        </dialog>
        <template data-row-template><tr>
            <td><div class="experiences-name-cell"><strong data-title></strong><span data-excerpt></span></div></td>
            <td data-destination-name></td><td><span class="experiences-rating" data-rating></span></td>
            <td><span class="experiences-badge" data-status-badge></span></td><td data-created></td>
            <td><div class="experiences-row-actions"><button type="button" data-view>View</button><button type="button" data-update-status>Update status</button></div></td>
        </tr></template>
    </section>
@endsection

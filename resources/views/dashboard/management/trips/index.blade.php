@extends('layouts.dashboard')

@section('title', 'Trips | JST')
@section('page', 'admin-trips')

@section('dashboard-content')
    <section class="trip-admin-page" data-trips-page>
        <header class="trip-admin-heading"><div><p class="trip-admin-eyebrow">Traveler planning</p><h1>Trips</h1><p>Review saved trip plans and their itineraries.</p></div></header>
        <div class="trip-admin-toolbar">
            <label class="trip-admin-search"><span class="sr-only">Search trips or travelers</span><input class="text-input" type="search" data-search placeholder="Search trips or travelers" autocomplete="off"></label>
            <label class="trip-admin-filter"><span class="sr-only">Trip status</span><select class="text-input" data-status><option value="all">All statuses</option><option value="draft">Draft</option><option value="saved">Saved</option></select></label>
            <label class="trip-admin-filter"><span class="sr-only">Trips starting from</span><input class="text-input" type="date" data-start-from aria-label="Trips starting from"></label>
            <label class="trip-admin-filter"><span class="sr-only">Trips starting through</span><input class="text-input" type="date" data-start-to aria-label="Trips starting through"></label>
        </div>
        <p class="trip-admin-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="trip-admin-table-card" aria-label="Trips">
            <div class="trip-admin-table-wrap" data-table-wrap><table class="trip-admin-table"><thead><tr><th>Trip</th><th>Traveler</th><th>Travel dates</th><th>People</th><th>Itinerary</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody data-rows></tbody></table></div>
            <div class="trip-admin-state" data-state role="status" aria-live="polite"><span class="trip-admin-spinner" aria-hidden="true"></span><span data-state-text>Loading trips…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="trip-admin-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="trip-admin-dialog" data-details-dialog aria-labelledby="trip-details-title"><header class="trip-admin-dialog-head"><div><p>Trip details</p><h2 id="trip-details-title" data-detail-title></h2></div><button type="button" class="trip-admin-close" data-close aria-label="Close details">×</button></header><div class="trip-admin-dialog-body"><p class="trip-admin-message" data-details-message role="status" aria-live="polite" hidden></p><dl class="trip-admin-details"><div><dt>Traveler</dt><dd data-traveler></dd></div><div><dt>Email</dt><dd data-email></dd></div><div><dt>Travel dates</dt><dd data-dates></dd></div><div><dt>Status</dt><dd data-detail-status></dd></div><div><dt>Travelers</dt><dd data-travelers-count></dd></div><div><dt>Group type</dt><dd data-group></dd></div><div><dt>Budget</dt><dd data-budget></dd></div><div><dt>Starting point</dt><dd data-starting-point></dd></div><div><dt>AI generated</dt><dd data-ai></dd></div><div><dt>Created</dt><dd data-created></dd></div><div class="trip-admin-wide"><dt>Notes</dt><dd data-notes></dd></div></dl><section class="trip-admin-itinerary"><div class="trip-admin-itinerary-head"><h3>Itinerary <span data-item-count></span></h3><a class="button button--outline" data-open-itinerary href="{{ route('admin.itinerary-items') }}">View itinerary items</a></div><ol data-item-list></ol><p data-no-items hidden>No itinerary items have been added to this trip.</p></section></div><footer class="trip-admin-dialog-actions"><button type="button" class="button button--outline" data-close>Close</button></footer></dialog>
        <template data-row-template><tr><td><strong data-title></strong><small data-starting-point></small></td><td><span data-traveler></span><small data-email></small></td><td data-dates></td><td data-travelers></td><td data-count></td><td><span class="trip-admin-badge" data-status></span></td><td><button type="button" class="trip-admin-view" data-view>View</button></td></tr></template>
    </section>
@endsection

@extends('layouts.dashboard')

@section('title', 'Platform Settings | JST')
@section('page', 'admin-platform-settings')

@section('dashboard-content')
<section class="platform-settings-page" data-platform-settings-page>
    <header class="platform-settings-heading">
        <div><p class="platform-settings-eyebrow">System configuration</p><h1>Platform Settings</h1><p class="platform-settings-intro">Manage booking defaults and platform rules.</p></div>
        <button class="button button--primary" type="button" data-open-create><span aria-hidden="true">+</span> Add setting</button>
    </header>
    <div class="platform-settings-toolbar">
        <label class="platform-settings-search"><span class="sr-only">Search settings</span><input type="search" class="text-input" data-search placeholder="Search settings" autocomplete="off"></label>
        <label class="platform-settings-filter"><span class="sr-only">Filter settings group</span><select class="text-input" data-group><option value="all">All groups</option><option value="booking_finance">Bookings &amp; revenue</option><option value="booking_policy">Booking policy</option><option value="other">Other settings</option></select></label>
    </div>
    <p class="platform-settings-feedback" data-feedback role="status" aria-live="polite" hidden></p>
    <section class="platform-settings-table-card" aria-label="Platform settings">
        <div class="platform-settings-table-wrap" data-table-wrap>
            <table class="platform-settings-table"><thead><tr><th scope="col"><button type="button" data-sort="key">Setting <span aria-hidden="true">↕</span></button></th><th scope="col">Group</th><th scope="col">Type</th><th scope="col">Current value</th><th scope="col">Scope</th><th scope="col">Updated</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead><tbody data-rows></tbody></table>
        </div>
        <div class="platform-settings-state" data-state role="status" aria-live="polite"><span class="platform-settings-spinner" aria-hidden="true"></span><span data-state-text>Loading settings…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
        <footer class="platform-settings-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
    </section>
    <dialog class="platform-settings-dialog" data-form-dialog aria-labelledby="platform-settings-form-title">
        <form data-form method="dialog" novalidate>
            <header class="platform-settings-dialog-head"><div><p data-form-eyebrow>New setting</p><h2 id="platform-settings-form-title" data-form-title>Add setting</h2></div><button type="button" class="platform-settings-close" data-close-form aria-label="Close dialog">×</button></header>
            <div class="platform-settings-dialog-body"><p class="platform-settings-form-message" data-form-message role="alert" hidden></p>
                <div class="platform-settings-field" data-create-name><label for="setting-name">Setting name</label><input id="setting-name" class="text-input" name="name" maxlength="60" required autocomplete="off"><p class="platform-settings-field-error" data-error="name"></p></div>
                <div class="platform-settings-name-readonly" data-edit-name hidden><span>Setting</span><strong data-setting-name></strong><small data-setting-protection></small></div>
                <div class="platform-settings-field"><label for="setting-type">Value type</label><select id="setting-type" class="text-input" name="value_type" required><option value="string">Text</option><option value="decimal">Decimal number</option><option value="integer">Whole number</option><option value="boolean">On or off</option></select><p class="platform-settings-field-error" data-error="value_type"></p></div>
                <div class="platform-settings-field"><label for="setting-value-control">Value <span data-value-optional hidden>Optional</span></label><div data-value-control></div><p class="platform-settings-field-error" data-error="value"></p><p class="platform-settings-field-hint" data-value-hint></p></div>
                <div class="platform-settings-field"><label for="setting-description">Description <span>Optional</span></label><textarea id="setting-description" class="text-input" name="description" rows="3" maxlength="255"></textarea><p class="platform-settings-field-error" data-error="description"></p></div>
            </div>
            <footer class="platform-settings-dialog-actions"><button type="button" class="button button--outline" data-close-form>Cancel</button><button type="submit" class="button button--primary" data-submit><span data-submit-label>Create setting</span></button></footer>
        </form>
    </dialog>
    <dialog class="platform-settings-dialog platform-settings-dialog--details" data-details-dialog aria-labelledby="platform-setting-details-title"><header class="platform-settings-dialog-head"><div><p>Setting details</p><h2 id="platform-setting-details-title" data-detail-title></h2></div><button type="button" class="platform-settings-close" data-close-details aria-label="Close details">×</button></header><div class="platform-settings-dialog-body"><dl class="platform-settings-details-grid"><div><dt>Group</dt><dd data-detail-group></dd></div><div><dt>Value type</dt><dd data-detail-type></dd></div><div><dt>Scope</dt><dd data-detail-scope></dd></div><div><dt>Last updated</dt><dd data-detail-updated></dd></div><div class="platform-settings-detail-wide"><dt>Current value</dt><dd data-detail-value></dd></div><div class="platform-settings-detail-wide"><dt>Description</dt><dd data-detail-description></dd></div></dl><p class="platform-settings-sensitive-note" data-sensitive-note hidden>Sensitive values are never returned by JST. A saved value is shown as hidden.</p></div><footer class="platform-settings-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--danger" data-detail-delete hidden>Delete setting</button><button type="button" class="button button--primary" data-detail-edit disabled>Edit setting</button></footer></dialog>
    <dialog class="platform-settings-dialog platform-settings-dialog--confirm" data-delete-dialog aria-labelledby="platform-setting-delete-title"><header class="platform-settings-dialog-head"><div><p>Confirm deletion</p><h2 id="platform-setting-delete-title">Delete setting?</h2></div><button type="button" class="platform-settings-close" data-close-delete aria-label="Close confirmation">×</button></header><div class="platform-settings-dialog-body"><p data-delete-copy></p><p class="platform-settings-form-message" data-delete-message role="alert" hidden></p></div><footer class="platform-settings-dialog-actions"><button type="button" class="button button--outline" data-close-delete>Cancel</button><button type="button" class="button button--danger" data-confirm-delete>Delete setting</button></footer></dialog>
    <template data-row-template><tr><td><div class="platform-settings-name-cell"><strong data-name></strong><span data-description></span></div></td><td><span class="platform-settings-group" data-group-label></span></td><td><span class="platform-settings-type" data-type></span></td><td><span class="platform-settings-value" data-value></span></td><td><span class="platform-settings-scope" data-scope></span></td><td data-updated></td><td><div class="platform-settings-row-actions"><button type="button" data-view>View</button><button type="button" data-edit>Edit</button><button type="button" data-delete>Delete</button></div></td></tr></template>
    <template data-value-string><input id="setting-value-control" class="text-input" name="value" type="text" maxlength="255" required autocomplete="off"></template>
    <template data-value-decimal><input id="setting-value-control" class="text-input" name="value" type="number" step="any" maxlength="255" required inputmode="decimal"></template>
    <template data-value-integer><input id="setting-value-control" class="text-input" name="value" type="number" step="1" maxlength="255" required inputmode="numeric"></template>
    <template data-value-boolean><select id="setting-value-control" class="text-input" name="value" required><option value="" data-keep-value hidden>Keep saved value</option><option value="true">Enabled</option><option value="false">Disabled</option></select></template>
</section>
@endsection

@extends('layouts.dashboard')

@section('title', 'Users | JST')
@section('page', 'admin-users')

@section('dashboard-content')
    <section class="users-page" data-users-page>
        <header class="users-heading">
            <div>
                <p class="users-eyebrow">Platform management</p>
                <h1>Users</h1>
                <p class="users-intro">Review accounts and manage access.</p>
            </div>
        </header>
        <div class="users-toolbar">
            <label class="users-search"><span class="sr-only">Search users</span><input type="search" class="text-input" data-search placeholder="Search name or email" autocomplete="off"></label>
            <label class="users-filter"><span class="sr-only">Filter by role</span><select class="text-input" data-role>
                <option value="all">All roles</option>
                <option value="system_admin">System administrator</option>
                <option value="content_admin">Content administrator</option>
                <option value="provider">Provider</option>
                <option value="traveler">Traveler</option>
            </select></label>
            <label class="users-filter"><span class="sr-only">Filter by account status</span><select class="text-input" data-status>
                <option value="all">All account statuses</option>
                <option value="active">Active</option>
                <option value="inactive">Inactive</option>
            </select></label>
        </div>
        <p class="users-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="users-table-card" aria-label="User accounts">
            <div class="users-table-wrap" data-table-wrap>
                <table class="users-table">
                    <thead><tr><th scope="col">User</th><th scope="col">Email</th><th scope="col">Role</th><th scope="col">Account status</th><th scope="col">Registered</th><th scope="col"><span class="sr-only">Actions</span></th></tr></thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="users-state" data-state role="status" aria-live="polite"><span class="users-spinner" aria-hidden="true"></span><span data-state-text>Loading users…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="users-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="users-dialog" data-details-dialog aria-labelledby="user-details-title">
            <header class="users-dialog-head"><div><p>Account details</p><h2 id="user-details-title" data-detail-title></h2></div><button type="button" class="users-close" data-close-details aria-label="Close details">×</button></header>
            <div class="users-dialog-body">
                <p class="users-dialog-message" data-details-message role="status" aria-live="polite" hidden></p>
                <dl class="users-details-grid">
                    <div><dt>Email</dt><dd data-detail-email></dd></div>
                    <div><dt>Phone</dt><dd data-detail-phone></dd></div>
                    <div><dt>Role</dt><dd data-detail-role></dd></div>
                    <div><dt>Account status</dt><dd data-detail-status></dd></div>
                    <div><dt>Country</dt><dd data-detail-country></dd></div>
                    <div><dt>Registered</dt><dd data-detail-created></dd></div>
                    <div class="users-detail-wide"><dt>Travel preferences</dt><dd data-detail-preferences></dd></div>
                </dl>
            </div>
            <footer class="users-dialog-actions"><button type="button" class="button button--outline" data-close-details>Close</button><button type="button" class="button button--primary" data-open-status disabled>Change account status</button></footer>
        </dialog>
        <dialog class="users-dialog users-dialog--confirm" data-status-dialog aria-labelledby="user-status-title">
            <form data-status-form method="dialog" novalidate>
                <header class="users-dialog-head"><div><p>Account access</p><h2 id="user-status-title" data-status-title>Change account status</h2></div><button type="button" class="users-close" data-close-status aria-label="Close confirmation">×</button></header>
                <div class="users-dialog-body">
                    <dl class="users-status-summary"><div><dt>User</dt><dd data-status-name></dd></div><div><dt>Current status</dt><dd data-status-current></dd></div><div><dt>New status</dt><dd data-status-target-label></dd></div></dl>
                    <p class="users-status-impact" data-status-impact></p>
                    <p class="users-field-error" data-status-error role="alert"></p>
                    <p class="users-dialog-message" data-status-message role="alert" hidden></p>
                </div>
                <footer class="users-dialog-actions"><button type="button" class="button button--outline" data-close-status>Cancel</button><button type="submit" class="button button--primary" data-confirm-status>Confirm change</button></footer>
            </form>
        </dialog>
        <template data-row-template><tr><td><div class="users-name-cell"><strong data-name></strong></div></td><td data-email></td><td><span class="users-role" data-role-badge></span></td><td><span class="users-status" data-status-badge></span></td><td data-created></td><td><div class="users-row-actions"><button type="button" data-view>View</button><button type="button" data-toggle-status></button></div></td></tr></template>
    </section>
@endsection

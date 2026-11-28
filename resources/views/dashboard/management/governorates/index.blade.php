@extends('layouts.dashboard')

@section('title', 'Governorates | JST')
@section('page', 'admin-governorates')

@section('dashboard-content')
    <section class="governorates-page" data-governorates-page>
        <header class="governorates-heading">
            <div>
                <p class="governorates-eyebrow">Locations</p>
                <h1>Governorates</h1>
                <p class="governorates-intro">Manage the regions used across destinations and events.</p>
            </div>
            <button class="button button--primary" type="button" data-open-create><span aria-hidden="true">+</span> Add
                governorate</button>
        </header>
        <div class="governorates-toolbar">
            <label class="governorates-search"><span class="sr-only">Search governorates</span><input type="search"
                    class="text-input" data-search placeholder="Search governorates" autocomplete="off"></label>
            <label class="governorates-filter"><span class="sr-only">Filter by status</span><select class="text-input"
                    data-status>
                    <option value="all">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select></label>
        </div>
        <p class="governorates-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="governorates-table-card" aria-label="Governorates">
            <div class="governorates-table-wrap" data-table-wrap>
                <table class="governorates-table">
                    <thead>
                        <tr>
                            <th scope="col">Governorate</th>
                            <th scope="col">Destinations</th>
                            <th scope="col">Events</th>
                            <th scope="col">Providers</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="governorates-state" data-state role="status" aria-live="polite"><span class="governorates-spinner"
                    aria-hidden="true"></span><span data-state-text>Loading governorates…</span><button
                    class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="governorates-pagination" data-pagination hidden><span data-page-summary></span>
                <div><button type="button" class="button button--outline" data-previous>Previous</button><span
                        data-page-label></span><button type="button" class="button button--outline" data-next>Next</button>
                </div>
            </footer>
        </section>
        <dialog class="governorates-dialog" data-form-dialog aria-labelledby="governorates-form-title">
            <form data-form method="dialog" novalidate>
                <header class="governorates-dialog-head">
                    <div>
                        <p data-form-eyebrow>New record</p>
                        <h2 id="governorates-form-title" data-form-title>Add governorate</h2>
                    </div><button type="button" class="governorates-close" data-close-form
                        aria-label="Close dialog">×</button>
                </header>
                <div class="governorates-dialog-body">
                    <p class="governorates-form-message" data-form-message role="alert" hidden></p>
                    <div class="governorates-field"><label for="governorate-name">Governorate name</label><input
                            id="governorate-name" class="text-input" name="name" maxlength="50" required
                            autocomplete="off">
                        <p class="governorates-field-error" data-error="name"></p>
                    </div>
                    <div class="governorates-field"><label for="governorate-description">Description
                            <span>Optional</span></label>
                        <textarea id="governorate-description" class="text-input" name="description" rows="4" maxlength="5000"></textarea>
                        <p class="governorates-field-error" data-error="description"></p>
                    </div>
                    <label class="governorates-toggle"><span><strong>Active</strong><small>Available for use across
                                JST.</small></span><input type="checkbox" name="is_active" checked><span
                            aria-hidden="true"></span></label>
                </div>
                <footer class="governorates-dialog-actions"><button type="button" class="button button--outline"
                        data-close-form>Cancel</button><button type="submit" class="button button--primary"
                        data-submit><span data-submit-label>Create governorate</span></button></footer>
            </form>
        </dialog>
        <dialog class="governorates-dialog governorates-dialog--details" data-details-dialog
            aria-labelledby="governorate-details-title">
            <header class="governorates-dialog-head">
                <div>
                    <p>Record details</p>
                    <h2 id="governorate-details-title" data-detail-title></h2>
                </div><button type="button" class="governorates-close" data-close-details
                    aria-label="Close details">×</button>
            </header>
            <div class="governorates-dialog-body">
                <dl class="governorates-details-grid">
                    <div>
                        <dt>Status</dt>
                        <dd data-detail-status></dd>
                    </div>
                    <div>
                        <dt>Last updated</dt>
                        <dd data-detail-updated></dd>
                    </div>
                    <div class="governorates-detail-wide">
                        <dt>Description</dt>
                        <dd data-detail-description></dd>
                    </div>
                </dl>
                <section class="governorates-related">
                    <h3>Related records</h3>
                    <div><span><strong data-detail-destinations>0</strong>Destinations</span><span><strong
                                data-detail-events>0</strong>Events</span><span><strong
                                data-detail-providers>0</strong>Providers</span></div>
                </section>
            </div>
            <footer class="governorates-dialog-actions"><button type="button" class="button button--outline"
                    data-close-details>Close</button><button type="button" class="button button--primary"
                    data-detail-edit>Edit governorate</button></footer>
        </dialog>
        <dialog class="governorates-dialog governorates-dialog--confirm" data-delete-dialog
            aria-labelledby="governorate-delete-title">
            <header class="governorates-dialog-head">
                <div>
                    <p>Confirm deletion</p>
                    <h2 id="governorate-delete-title">Delete governorate?</h2>
                </div><button type="button" class="governorates-close" data-close-delete
                    aria-label="Close confirmation">×</button>
            </header>
            <div class="governorates-dialog-body">
                <p data-delete-copy></p>
                <p class="governorates-form-message" data-delete-message role="alert" hidden></p>
            </div>
            <footer class="governorates-dialog-actions"><button type="button" class="button button--outline"
                    data-close-delete>Cancel</button><button type="button" class="button button--danger"
                    data-confirm-delete>Delete governorate</button></footer>
        </dialog>
        <template data-row-template>
            <tr>
                <td>
                    <div class="governorates-name-cell"><strong data-name></strong><span data-description></span></div>
                </td>
                <td data-destinations></td>
                <td data-events></td>
                <td data-providers></td>
                <td><span class="governorates-status" data-status-badge></span></td>
                <td>
                    <div class="governorates-row-actions"><button type="button" data-view>View</button><button
                            type="button" data-edit>Edit</button><button type="button" data-delete>Delete</button></div>
                </td>
            </tr>
        </template>
    </section>
@endsection

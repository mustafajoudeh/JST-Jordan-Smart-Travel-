@extends('layouts.dashboard')

@section('title', 'Destinations | JST')
@section('page', 'admin-destinations')

@section('dashboard-content')
    <section class="destinations-page" data-destinations-page>
        <header class="destinations-heading">
            <div>
                <p class="destinations-eyebrow">Content management</p>
                <h1>Destinations</h1>
                <p class="destinations-intro">Review places and manage their publication status.</p>
            </div>
        </header>
        <div class="destinations-toolbar">
            <label class="destinations-search"><span class="sr-only">Search destinations</span><input type="search"
                    class="text-input" data-search placeholder="Search destinations" autocomplete="off"></label>
            <label class="destinations-filter"><span class="sr-only">Filter by governorate</span><select class="text-input"
                    data-governorate>
                    <option value="">All governorates</option>
                </select></label>
            <label class="destinations-filter"><span class="sr-only">Filter by category</span><select class="text-input"
                    data-category>
                    <option value="">All categories</option>
                </select></label>
            <label class="destinations-filter"><span class="sr-only">Filter by publication status</span><select
                    class="text-input" data-status>
                    <option value="all">All statuses</option>
                    <option value="draft">Draft</option>
                    <option value="published">Published</option>
                    <option value="inactive">Inactive</option>
                </select></label>
        </div>
        <p class="destinations-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="destinations-table-card" aria-label="Destinations">
            <div class="destinations-table-wrap" data-table-wrap>
                <table class="destinations-table">
                    <thead>
                        <tr>
                            <th scope="col"><button type="button" data-sort="name">Destination <span
                                        aria-hidden="true">↕</span></button></th>
                            <th scope="col">Governorate</th>
                            <th scope="col">Category</th>
                            <th scope="col"><button type="button" data-sort="estimated_cost">Estimated cost <span
                                        aria-hidden="true">↕</span></button></th>
                            <th scope="col"><button type="button" data-sort="status">Status <span
                                        aria-hidden="true">↕</span></button></th>
                            <th scope="col">Created</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="destinations-state" data-state role="status" aria-live="polite"><span class="destinations-spinner"
                    aria-hidden="true"></span><span data-state-text>Loading destinations…</span><button
                    class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="destinations-pagination" data-pagination hidden><span data-page-summary></span>
                <div><button type="button" class="button button--outline" data-previous>Previous</button><span
                        data-page-label></span><button type="button" class="button button--outline" data-next>Next</button>
                </div>
            </footer>
        </section>
        <dialog class="destinations-dialog destinations-dialog--details" data-details-dialog
            aria-labelledby="destination-details-title">
            <header class="destinations-dialog-head">
                <div>
                    <p>Destination details</p>
                    <h2 id="destination-details-title" data-detail-title></h2>
                </div><button type="button" class="destinations-close" data-close-details
                    aria-label="Close details">×</button>
            </header>
            <div class="destinations-dialog-body">
                <dl class="destinations-details-grid">
                    <div>
                        <dt>Governorate</dt>
                        <dd data-detail-governorate></dd>
                    </div>
                    <div>
                        <dt>Category</dt>
                        <dd data-detail-category></dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd data-detail-status></dd>
                    </div>
                    <div>
                        <dt>Created by</dt>
                        <dd data-detail-creator></dd>
                    </div>
                    <div>
                        <dt>Address</dt>
                        <dd data-detail-address></dd>
                    </div>
                    <div>
                        <dt>Coordinates</dt>
                        <dd data-detail-coordinates></dd>
                    </div>
                    <div>
                        <dt>Suggested visit</dt>
                        <dd data-detail-duration></dd>
                    </div>
                    <div>
                        <dt>Opening hours</dt>
                        <dd data-detail-hours></dd>
                    </div>
                    <div>
                        <dt>Estimated cost</dt>
                        <dd data-detail-cost></dd>
                    </div>
                    <div>
                        <dt>Source</dt>
                        <dd data-detail-source></dd>
                    </div>
                    <div>
                        <dt>Last verified</dt>
                        <dd data-detail-verified></dd>
                    </div>
                    <div>
                        <dt>Created</dt>
                        <dd data-detail-created></dd>
                    </div>
                    <div>
                        <dt>Last updated</dt>
                        <dd data-detail-updated></dd>
                    </div>
                    <div class="destinations-detail-wide">
                        <dt>Description</dt>
                        <dd data-detail-description></dd>
                    </div>
                    <div class="destinations-detail-wide">
                        <dt>Tags</dt>
                        <dd data-detail-tags></dd>
                    </div>
                </dl>
                <section class="destinations-related">
                    <h3>Related records</h3>
                    <div><span><strong data-detail-activities>0</strong>Activities</span><span><strong
                                data-detail-events>0</strong>Events</span><span><strong
                                data-detail-experiences>0</strong>Experiences</span><span><strong
                                data-detail-services>0</strong>Services</span><span><strong
                                data-detail-favorites>0</strong>Favorites</span><span><strong
                                data-detail-media>0</strong>Media items</span></div>
                </section>
            </div>
            <footer class="destinations-dialog-actions"><button type="button" class="button button--outline"
                    data-close-details>Close</button><button type="button" class="button button--primary" data-open-status
                    disabled>Update status</button></footer>
        </dialog>
        <dialog class="destinations-dialog destinations-dialog--status" data-status-dialog
            aria-labelledby="destination-status-title">
            <form data-status-form method="dialog" novalidate>
                <header class="destinations-dialog-head">
                    <div>
                        <p>Publication review</p>
                        <h2 id="destination-status-title" data-status-title>Update destination status</h2>
                    </div><button type="button" class="destinations-close" data-close-status
                        aria-label="Close status dialog">×</button>
                </header>
                <div class="destinations-dialog-body">
                    <dl class="destinations-status-summary">
                        <div>
                            <dt>Destination</dt>
                            <dd data-status-name></dd>
                        </div>
                        <div>
                            <dt>Current status</dt>
                            <dd data-status-current></dd>
                        </div>
                    </dl>
                    <div class="destinations-field"><label for="destination-status-target">New status</label><select
                            id="destination-status-target" class="text-input" name="status" data-status-target required>
                            <option value="">Choose a status</option>
                            <option value="published">Published</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <p class="destinations-field-error" data-status-error></p>
                    </div>
                    <p class="destinations-status-impact" data-status-impact></p>
                    <p class="destinations-form-message" data-status-message role="alert" hidden></p>
                </div>
                <footer class="destinations-dialog-actions"><button type="button" class="button button--outline"
                        data-close-status>Cancel</button><button type="submit" class="button button--primary"
                        data-confirm-status>Confirm status change</button></footer>
            </form>
        </dialog>
        <template data-row-template>
            <tr>
                <td>
                    <div class="destinations-name-cell"><strong data-name></strong><span data-description></span></div>
                </td>
                <td data-governorate-name></td>
                <td data-category-name></td>
                <td data-cost></td>
                <td><span class="destinations-status" data-status-badge></span></td>
                <td data-created></td>
                <td>
                    <div class="destinations-row-actions"><button type="button" data-view>View</button><button
                            type="button" data-update-status>Update status</button></div>
                </td>
            </tr>
        </template>
    </section>
@endsection

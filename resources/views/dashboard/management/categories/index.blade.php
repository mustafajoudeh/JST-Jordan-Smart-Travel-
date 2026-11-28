@extends('layouts.dashboard')

@section('title', 'Categories | JST')
@section('page', 'admin-categories')

@section('dashboard-content')
    <section class="categories-page" data-categories-page>
        <header class="categories-heading">
            <div>
                <p class="categories-eyebrow">Classification</p>
                <h1>Categories</h1>
                <p class="categories-intro">Organize tourism and service content across JST.</p>
            </div>
            <button class="button button--primary" type="button" data-open-create><span aria-hidden="true">+</span> Add
                category</button>
        </header>
        <div class="categories-toolbar">
            <label class="categories-search"><span class="sr-only">Search categories</span><input type="search"
                    class="text-input" data-search placeholder="Search categories" autocomplete="off"></label>
            <label class="categories-filter"><span class="sr-only">Filter by type</span><select class="text-input"
                    data-kind>
                    <option value="all">All types</option>
                    <option value="tourism">Tourism</option>
                    <option value="service">Services</option>
                </select></label>
            <label class="categories-filter"><span class="sr-only">Filter by status</span><select class="text-input"
                    data-status>
                    <option value="all">All statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select></label>
        </div>
        <p class="categories-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="categories-table-card" aria-label="Categories">
            <div class="categories-table-wrap" data-table-wrap>
                <table class="categories-table">
                    <thead>
                        <tr>
                            <th scope="col"><button type="button" data-sort="name">Category <span
                                        aria-hidden="true">↕</span></button></th>
                            <th scope="col"><button type="button" data-sort="kind">Type <span
                                        aria-hidden="true">↕</span></button></th>
                            <th scope="col">Destinations</th>
                            <th scope="col">Activities</th>
                            <th scope="col">Services</th>
                            <th scope="col">Status</th>
                            <th scope="col"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody data-rows></tbody>
                </table>
            </div>
            <div class="categories-state" data-state role="status" aria-live="polite"><span class="categories-spinner"
                    aria-hidden="true"></span><span data-state-text>Loading categories…</span><button
                    class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="categories-pagination" data-pagination hidden><span data-page-summary></span>
                <div><button type="button" class="button button--outline" data-previous>Previous</button><span
                        data-page-label></span><button type="button" class="button button--outline" data-next>Next</button>
                </div>
            </footer>
        </section>
        <dialog class="categories-dialog" data-form-dialog aria-labelledby="categories-form-title">
            <form data-form method="dialog" novalidate>
                <header class="categories-dialog-head">
                    <div>
                        <p data-form-eyebrow>New record</p>
                        <h2 id="categories-form-title" data-form-title>Add category</h2>
                    </div><button type="button" class="categories-close" data-close-form
                        aria-label="Close dialog">×</button>
                </header>
                <div class="categories-dialog-body">
                    <p class="categories-form-message" data-form-message role="alert" hidden></p>
                    <div class="categories-field"><label for="category-kind">Category type</label><select id="category-kind"
                            class="text-input" name="kind" required>
                            <option value="tourism">Tourism</option>
                            <option value="service">Services</option>
                        </select>
                        <p class="categories-field-error" data-error="kind"></p>
                    </div>
                    <div class="categories-field"><label for="category-name">Category name</label><input id="category-name"
                            class="text-input" name="name" maxlength="60" required autocomplete="off">
                        <p class="categories-field-error" data-error="name"></p>
                    </div>
                    <div class="categories-field"><label for="category-description">Description
                            <span>Optional</span></label>
                        <textarea id="category-description" class="text-input" name="description" rows="4" maxlength="255"></textarea>
                        <p class="categories-field-error" data-error="description"></p>
                    </div>
                    <label class="categories-toggle"><span><strong>Active</strong><small>Available for use across
                                JST.</small></span><input type="checkbox" name="is_active" checked><span
                            aria-hidden="true"></span></label>
                </div>
                <footer class="categories-dialog-actions"><button type="button" class="button button--outline"
                        data-close-form>Cancel</button><button type="submit" class="button button--primary"
                        data-submit><span data-submit-label>Create category</span></button></footer>
            </form>
        </dialog>
        <dialog class="categories-dialog categories-dialog--details" data-details-dialog
            aria-labelledby="category-details-title">
            <header class="categories-dialog-head">
                <div>
                    <p>Record details</p>
                    <h2 id="category-details-title" data-detail-title></h2>
                </div><button type="button" class="categories-close" data-close-details
                    aria-label="Close details">×</button>
            </header>
            <div class="categories-dialog-body">
                <dl class="categories-details-grid">
                    <div>
                        <dt>Type</dt>
                        <dd data-detail-kind></dd>
                    </div>
                    <div>
                        <dt>Status</dt>
                        <dd data-detail-status></dd>
                    </div>
                    <div>
                        <dt>Last updated</dt>
                        <dd data-detail-updated></dd>
                    </div>
                    <div class="categories-detail-wide">
                        <dt>Description</dt>
                        <dd data-detail-description></dd>
                    </div>
                </dl>
                <section class="categories-related">
                    <h3>Related records</h3>
                    <div><span><strong data-detail-destinations>0</strong>Destinations</span><span><strong
                                data-detail-activities>0</strong>Activities</span><span><strong
                                data-detail-services>0</strong>Services</span><span><strong
                                data-detail-providers>0</strong>Providers</span><span><strong
                                data-detail-travelers>0</strong>Interested travelers</span></div>
                </section>
            </div>
            <footer class="categories-dialog-actions"><button type="button" class="button button--outline"
                    data-close-details>Close</button><button type="button" class="button button--primary"
                    data-detail-edit disabled>Edit category</button></footer>
        </dialog>
        <dialog class="categories-dialog categories-dialog--confirm" data-delete-dialog
            aria-labelledby="category-delete-title">
            <header class="categories-dialog-head">
                <div>
                    <p>Confirm deletion</p>
                    <h2 id="category-delete-title">Delete category?</h2>
                </div><button type="button" class="categories-close" data-close-delete
                    aria-label="Close confirmation">×</button>
            </header>
            <div class="categories-dialog-body">
                <p data-delete-copy></p>
                <p class="categories-form-message" data-delete-message role="alert" hidden></p>
            </div>
            <footer class="categories-dialog-actions"><button type="button" class="button button--outline"
                    data-close-delete>Cancel</button><button type="button" class="button button--danger"
                    data-confirm-delete>Delete category</button></footer>
        </dialog>
        <template data-row-template>
            <tr>
                <td>
                    <div class="categories-name-cell"><strong data-name></strong><span data-description></span></div>
                </td>
                <td><span class="categories-kind" data-kind-badge></span></td>
                <td data-destinations></td>
                <td data-activities></td>
                <td data-services></td>
                <td><span class="categories-status" data-status-badge></span></td>
                <td>
                    <div class="categories-row-actions"><button type="button" data-view>View</button><button
                            type="button" data-edit>Edit</button><button type="button" data-delete>Delete</button></div>
                </td>
            </tr>
        </template>
    </section>
@endsection

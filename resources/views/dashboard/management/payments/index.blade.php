@extends('layouts.dashboard')

@section('title', 'Payments | JST')
@section('page', 'admin-payments')

@section('dashboard-content')
    <section class="payments-admin-page" data-payments-page>
        <header class="payments-admin-heading"><div><p class="payments-admin-eyebrow">Financial visibility</p><h1>Payments</h1><p>Inspect transaction activity and linked bookings.</p></div></header>
        <div class="payments-admin-toolbar">
            <label class="payments-admin-search"><span class="sr-only">Search transactions</span><input class="text-input" type="search" data-search placeholder="Search reference, traveler, or service" autocomplete="off"></label>
            <label class="payments-admin-filter"><span class="sr-only">Filter payment status</span><select class="text-input" data-status><option value="all">All statuses</option><option value="pending">Pending</option><option value="succeeded">Succeeded</option><option value="failed">Failed</option></select></label>
            <label class="payments-admin-filter"><span class="sr-only">Filter transaction type</span><select class="text-input" data-type><option value="all">All transaction types</option><option value="charge">Charges</option><option value="refund">Refunds</option></select></label>
            <label class="payments-admin-filter"><span class="sr-only">Filter payment method</span><select class="text-input" data-method><option value="all">All methods</option><option value="card">Card</option><option value="cliq">CliQ</option><option value="wallet">Wallet</option><option value="cash">Cash</option></select></label>
            <label class="payments-admin-filter payments-admin-currency"><span class="sr-only">Filter currency</span><input class="text-input" type="text" data-currency placeholder="Currency" maxlength="3" autocapitalize="characters"></label>
            <label class="payments-admin-filter"><span class="sr-only">Transactions from date</span><input class="text-input" type="date" data-date-from aria-label="Transactions from date"></label>
            <label class="payments-admin-filter"><span class="sr-only">Transactions through date</span><input class="text-input" type="date" data-date-to aria-label="Transactions through date"></label>
        </div>
        <p class="payments-admin-feedback" data-feedback role="status" aria-live="polite" hidden></p>
        <section class="payments-admin-table-card" aria-label="Payment transactions">
            <div class="payments-admin-table-wrap" data-table-wrap><table class="payments-admin-table"><thead><tr><th>Transaction reference</th><th>Traveler</th><th>Service</th><th>Type</th><th>Amount</th><th>Status</th><th>Transaction date</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody data-rows></tbody></table></div>
            <div class="payments-admin-state" data-state role="status" aria-live="polite"><span class="payments-admin-spinner" aria-hidden="true"></span><span data-state-text>Loading transactions…</span><button class="button button--outline" type="button" data-retry hidden>Try again</button></div>
            <footer class="payments-admin-pagination" data-pagination hidden><span data-page-summary></span><div><button type="button" class="button button--outline" data-previous>Previous</button><span data-page-label></span><button type="button" class="button button--outline" data-next>Next</button></div></footer>
        </section>
        <dialog class="payments-admin-dialog" data-details-dialog aria-labelledby="payment-details-title">
            <header class="payments-admin-dialog-head"><div><p>Transaction details</p><h2 id="payment-details-title" data-detail-title></h2></div><button type="button" class="payments-admin-close" data-close aria-label="Close transaction details">×</button></header>
            <div class="payments-admin-dialog-body"><p class="payments-admin-message" data-details-message role="alert" aria-live="polite" hidden></p>
                <section class="payments-admin-detail-section"><h3>Transaction</h3><dl class="payments-admin-details"><div><dt>Reference</dt><dd data-reference></dd></div><div><dt>Type</dt><dd data-detail-type></dd></div><div><dt>Amount</dt><dd data-detail-amount></dd></div><div><dt>Status</dt><dd data-detail-status></dd></div><div><dt>Method</dt><dd data-detail-method></dd></div><div><dt>Gateway</dt><dd data-detail-gateway></dd></div><div><dt>Transaction date</dt><dd data-detail-date></dd></div></dl></section>
                <section class="payments-admin-detail-section"><h3>Booking</h3><dl class="payments-admin-details"><div><dt>Booking reference</dt><dd data-booking-reference></dd></div><div><dt>Service</dt><dd data-booking-service></dd></div><div><dt>Traveler</dt><dd data-booking-traveler></dd></div><div><dt>Traveler email</dt><dd data-booking-email></dd></div><div><dt>Booking date</dt><dd data-booking-date></dd></div><div><dt>Booking status</dt><dd data-booking-status></dd></div><div><dt>Booking payment status</dt><dd data-booking-payment-status></dd></div></dl></section>
                <section class="payments-admin-detail-section" data-related-section hidden><h3>Related transactions</h3><ul class="payments-admin-related" data-related></ul></section>
                <section class="payments-admin-detail-section" data-initiator-section hidden><h3>Initiated by</h3><dl class="payments-admin-details"><div><dt>Administrator</dt><dd data-initiator-name></dd></div><div><dt>Role</dt><dd data-initiator-role></dd></div></dl></section>
            </div><footer class="payments-admin-dialog-actions"><button type="button" class="button button--outline" data-close>Close</button></footer>
        </dialog>
        <template data-row-template><tr><td data-reference></td><td data-traveler></td><td data-service></td><td><span class="payments-admin-badge payments-admin-type" data-type></span></td><td data-amount></td><td><span class="payments-admin-badge" data-status></span></td><td data-date></td><td><button type="button" class="payments-admin-view" data-view>View</button></td></tr></template>
        <template data-related-template><li><span data-related-type></span><strong data-related-amount></strong><small data-related-meta></small></li></template>
    </section>
@endsection

<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Payment;
use App\Models\Provider;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PaymentsManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_payments_route_renders_a_read_only_management_page(): void
    {
        $this->get('/admin/payments')->assertOk()
            ->assertSee('data-page="admin-payments"', false)
            ->assertSee('data-payments-page', false)
            ->assertSee('Transactions')
            ->assertSee('data-view', false)
            ->assertDontSee('data-refund', false)
            ->assertDontSee('data-create', false)
            ->assertDontSee('data-delete', false);
    }

    public function test_system_admin_can_filter_search_and_paginate_newest_transactions(): void
    {
        $adminToken = User::factory()->systemAdmin()->create()->createToken('payments-list')->plainTextToken;
        $booking = $this->booking();
        $first = Payment::factory()->create([
            'booking_id' => $booking->id,
            'gateway_reference' => 'JST-PAY-OLDER-CREATED',
            'currency' => 'JOD',
            'method' => 'card',
            'status' => 'pending',
            'created_at' => '2026-11-20 10:00:00',
            'paid_at' => '2026-11-24 10:00:00',
        ]);
        $second = Payment::factory()->create([
            'booking_id' => $booking->id,
            'gateway_reference' => 'JST-PAY-NEWER-CREATED',
            'currency' => 'JOD',
            'method' => 'card',
            'status' => 'pending',
            'created_at' => '2026-11-23 10:00:00',
            'paid_at' => '2026-11-23 10:00:00',
        ]);
        $tie = Payment::factory()->create([
            'booking_id' => $booking->id,
            'gateway_reference' => 'JST-PAY-TIED-DATE',
            'currency' => 'JOD',
            'method' => 'card',
            'status' => 'pending',
            'created_at' => '2026-11-19 10:00:00',
            'paid_at' => '2026-11-24 10:00:00',
        ]);
        Payment::factory()->create([
            'booking_id' => $booking->id,
            'gateway_reference' => 'JST-PAY-FAILED',
            'currency' => 'USD',
            'method' => 'wallet',
            'status' => 'failed',
            'created_at' => '2026-11-25 10:00:00',
        ]);

        $this->withToken($adminToken)
            ->getJson('/api/admin/payments?status=pending&type=charge&method=card&currency=jod&date_from=2026-11-23&date_to=2026-11-24&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.0.id', $tie->id)
            ->assertJsonPath('data.0.transaction_reference', 'JST-PAY-TIED-DATE')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.per_page', 1);

        $this->withToken($adminToken)
            ->getJson('/api/admin/payments?status=pending&type=charge&method=card&currency=JOD&date_from=2026-11-23&date_to=2026-11-24&per_page=1&page=2')
            ->assertOk()->assertJsonPath('data.0.id', $first->id)->assertJsonPath('meta.current_page', 2);

        $this->withToken($adminToken)->getJson('/api/admin/payments?search=JST-PAY-FAILED&status=failed')
            ->assertOk()->assertJsonPath('data.0.id', Payment::query()->where('gateway_reference', 'JST-PAY-FAILED')->value('id'))
            ->assertJsonPath('meta.total', 1);
        $this->withToken($adminToken)->getJson('/api/admin/payments?search='.$booking->user->first_name)
            ->assertOk()->assertJsonPath('meta.total', 4);
    }

    public function test_payment_details_include_safe_booking_and_related_payment_summaries(): void
    {
        $adminToken = User::factory()->systemAdmin()->create()->createToken('payments-details')->plainTextToken;
        $booking = $this->booking();
        $initiator = User::factory()->systemAdmin()->create(['first_name' => 'Finance', 'last_name' => 'Operator']);
        $charge = Payment::factory()->succeeded()->create([
            'booking_id' => $booking->id,
            'gateway_reference' => 'SAFE-CHARGE-REF',
            'initiated_by' => $initiator->id,
            'created_at' => '2026-11-21 09:00:00',
            'paid_at' => '2026-11-21 09:00:00',
        ]);
        $refund = Payment::factory()->refundOf($charge, '5.000')->create([
            'gateway_reference' => 'SAFE-REFUND-REF',
            'initiated_by' => $initiator->id,
        ]);
        $booking->refresh();
        $paymentFields = ['booking_id', 'type', 'parent_payment_id', 'amount', 'currency', 'method', 'gateway_reference', 'status', 'initiated_by', 'paid_at'];
        $bookingFields = ['status', 'payment_status', 'total_price', 'currency'];
        $beforeCharge = collect($paymentFields)->mapWithKeys(fn ($field) => [$field => $charge->getRawOriginal($field)])->all();
        $beforeRefund = collect($paymentFields)->mapWithKeys(fn ($field) => [$field => $refund->getRawOriginal($field)])->all();
        $beforeBooking = collect($bookingFields)->mapWithKeys(fn ($field) => [$field => $booking->getRawOriginal($field)])->all();

        $this->withToken($adminToken)->getJson("/api/admin/payments/{$refund->id}")->assertOk()
            ->assertJsonPath('data.transaction_reference', 'SAFE-REFUND-REF')
            ->assertJsonPath('data.type', 'refund')
            ->assertJsonPath('data.parent_payment.transaction_reference', 'SAFE-CHARGE-REF')
            ->assertJsonPath('data.parent_payment.type', 'charge')
            ->assertJsonPath('data.booking.reference', (string) $booking->id)
            ->assertJsonPath('data.booking.service', $booking->service->name)
            ->assertJsonPath('data.booking.traveler.name', trim($booking->user->first_name.' '.$booking->user->last_name))
            ->assertJsonPath('data.initiator.name', 'Finance Operator')
            ->assertJsonMissingPath('data.failure_reason')
            ->assertJsonMissingPath('data.card_number')
            ->assertJsonMissingPath('data.cvv')
            ->assertJsonMissingPath('data.gateway_payload')
            ->assertJsonMissingPath('data.api_token')
            ->assertJsonMissingPath('data.booking.contact_phone')
            ->assertJsonMissingPath('data.booking.customer_note');

        $this->withToken($adminToken)->getJson("/api/admin/payments/{$charge->id}")
            ->assertOk()->assertJsonPath('data.refunds.0.transaction_reference', 'SAFE-REFUND-REF');
        $this->withToken($adminToken)->getJson('/api/admin/payments/999999')->assertNotFound();

        $this->assertSame($beforeCharge, collect($paymentFields)->mapWithKeys(fn ($field) => [$field => $charge->fresh()->getRawOriginal($field)])->all());
        $this->assertSame($beforeRefund, collect($paymentFields)->mapWithKeys(fn ($field) => [$field => $refund->fresh()->getRawOriginal($field)])->all());
        $this->assertSame($beforeBooking, collect($bookingFields)->mapWithKeys(fn ($field) => [$field => $booking->fresh()->getRawOriginal($field)])->all());
    }

    public function test_payments_endpoints_are_system_admin_only_and_require_authentication(): void
    {
        $payment = Payment::factory()->create(['booking_id' => $this->booking()->id]);
        $this->getJson('/api/admin/payments')->assertUnauthorized();
        $this->getJson("/api/admin/payments/{$payment->id}")->assertUnauthorized();

        foreach ([
            User::factory()->contentAdmin()->create(),
            User::factory()->provider()->create(),
            User::factory()->create(),
        ] as $user) {
            $token = $user->createToken('payments-forbidden')->plainTextToken;
            $this->withToken($token)->getJson('/api/admin/payments')->assertForbidden();
            $this->withToken($token)->getJson("/api/admin/payments/{$payment->id}")->assertForbidden();
        }
    }

    public function test_payment_filters_and_date_ranges_are_validated(): void
    {
        $token = User::factory()->systemAdmin()->create()->createToken('payments-validation')->plainTextToken;
        $this->withToken($token)->getJson('/api/admin/payments?status=refunded')->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->withToken($token)->getJson('/api/admin/payments?type=chargeback')->assertUnprocessable()->assertJsonValidationErrors('type');
        $this->withToken($token)->getJson('/api/admin/payments?sort=initiated_by')->assertUnprocessable()->assertJsonValidationErrors('sort');
        $this->withToken($token)->getJson('/api/admin/payments?currency=LONG')->assertUnprocessable()->assertJsonValidationErrors('currency');
        $this->withToken($token)->getJson('/api/admin/payments?date_from=2026-12-20&date_to=2026-12-01')->assertUnprocessable()->assertJsonValidationErrors('date_to');
    }

    public function test_admin_payments_routes_are_read_only_and_write_attempts_cannot_change_records(): void
    {
        $payment = Payment::factory()->create(['booking_id' => $this->booking()->id]);
        $token = User::factory()->systemAdmin()->create()->createToken('payments-read-only')->plainTextToken;
        $original = $payment->fresh()->only(['booking_id', 'type', 'parent_payment_id', 'amount', 'currency', 'method', 'status', 'gateway_reference']);
        $methods = collect(Route::getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/admin/payments'))
            ->flatMap(fn ($route) => $route->methods())
            ->unique()->sort()->values()->all();
        $this->assertSame(['GET', 'HEAD'], $methods);

        $this->withToken($token)->postJson('/api/admin/payments', ['booking_id' => 999, 'amount' => 0])->assertStatus(405);
        $this->withToken($token)->patchJson("/api/admin/payments/{$payment->id}", ['amount' => '1.000', 'status' => 'succeeded'])->assertStatus(405);
        $this->withToken($token)->deleteJson("/api/admin/payments/{$payment->id}")->assertStatus(405);
        $this->withToken($token)->postJson("/api/admin/payments/{$payment->id}/refund", ['amount' => '1.000'])->assertNotFound();
        $this->withToken($token)->patchJson("/api/admin/payments/{$payment->id}/status", ['status' => 'succeeded'])->assertNotFound();

        $this->assertSame($original, $payment->fresh()->only(array_keys($original)));
        $this->assertDatabaseCount('payments', 1);
    }

    private function booking(): Booking
    {
        $suffix = substr(str_replace('.', '', uniqid('', true)), -8);
        $traveler = User::factory()->create();
        $providerUser = User::factory()->provider()->create();
        $governorate = Governorate::query()->create(['name' => 'Payment region '.$suffix, 'is_active' => true]);
        $category = Category::query()->create(['kind' => 'service', 'name' => 'Payment service '.$suffix, 'is_active' => true]);
        $provider = Provider::factory()->bookable()->create([
            'user_id' => $providerUser->id,
            'governorate_id' => $governorate->id,
            'category_id' => $category->id,
        ]);
        $service = Service::factory()->bookable()->create([
            'provider_id' => $provider->id,
            'destination_id' => null,
            'category_id' => $category->id,
        ]);

        return Booking::factory()->create([
            'user_id' => $traveler->id,
            'service_id' => $service->id,
        ]);
    }
}

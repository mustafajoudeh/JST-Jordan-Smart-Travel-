<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\PaymentListRequest;
use App\Http\Resources\AdminPaymentResource;
use App\Models\Payment;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminPaymentManagementController extends Controller
{
    private const LIST_RELATIONS = [
        'booking:id,user_id,service_id,booking_date,status,payment_status',
        'booking.user:id,first_name,last_name,email',
        'booking.service:id,name',
    ];

    private const DETAIL_RELATIONS = [
        ...self::LIST_RELATIONS,
        'initiator:id,first_name,last_name,role',
        'parentPayment:id,type,amount,currency,gateway_reference,status,paid_at,created_at',
        'refunds:id,parent_payment_id,type,amount,currency,gateway_reference,status,paid_at,created_at',
    ];

    public function index(PaymentListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Payment::query()->with(self::LIST_RELATIONS);

        if (($search = trim($filters['search'] ?? '')) !== '') {
            $query->where(fn ($builder) => $builder
                ->where('gateway_reference', 'like', "%{$search}%")
                ->orWhereHas('booking', function ($booking) use ($search): void {
                    $booking->whereHas('user', fn ($user) => $user
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])
                        ->orWhere('email', 'like', "%{$search}%"))
                        ->orWhereHas('service', fn ($service) => $service->where('name', 'like', "%{$search}%"));

                    $bookingReference = preg_replace('/^booking\s*#?/i', '', $search);
                    if (ctype_digit($bookingReference)) {
                        $booking->orWhereKey((int) $bookingReference);
                    }
                }));
        }

        foreach (['status', 'type', 'method'] as $filter) {
            if (($filters[$filter] ?? 'all') !== 'all') {
                $query->where($filter, $filters[$filter]);
            }
        }
        if (! empty($filters['currency'])) {
            $query->where('currency', strtoupper($filters['currency']));
        }
        if (! empty($filters['date_from'])) {
            $query->whereRaw('DATE(COALESCE(paid_at, created_at)) >= ?', [$filters['date_from']]);
        }
        if (! empty($filters['date_to'])) {
            $query->whereRaw('DATE(COALESCE(paid_at, created_at)) <= ?', [$filters['date_to']]);
        }

        $sort = $filters['sort'] ?? 'transaction_date';
        $direction = $filters['direction'] ?? 'desc';
        if ($sort === 'transaction_date') {
            $query->orderByRaw("COALESCE(paid_at, created_at) {$direction}");
        } else {
            $query->orderBy($sort, $direction);
        }

        return AdminPaymentResource::collection(
            $query->orderByDesc('id')->paginate($filters['per_page'] ?? 10)->withQueryString()
        );
    }

    public function show(Payment $payment): AdminPaymentResource
    {
        return new AdminPaymentResource($payment->load(self::DETAIL_RELATIONS));
    }
}

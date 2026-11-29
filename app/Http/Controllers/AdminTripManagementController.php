<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\TripListRequest;
use App\Http\Resources\AdminTripResource;
use App\Models\Trip;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminTripManagementController extends Controller
{
    public function index(TripListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Trip::query()
            ->with(['user:id,first_name,last_name,email'])
            ->withCount('items');

        if (($search = trim($filters['search'] ?? '')) !== '') {
            $query->where(fn ($builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhereHas('user', fn ($user) => $user
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])));
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }
        if (! empty($filters['traveler_id'])) {
            $query->where('user_id', $filters['traveler_id']);
        }
        if (! empty($filters['start_from'])) {
            $query->whereDate('start_date', '>=', $filters['start_from']);
        }
        if (! empty($filters['start_to'])) {
            $query->whereDate('start_date', '<=', $filters['start_to']);
        }

        $trips = $query
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return AdminTripResource::collection($trips);
    }

    public function show(Trip $trip): AdminTripResource
    {
        $trip->load([
            'user:id,first_name,last_name,email',
            'items.destination:id,name,status',
            'items.activity:id,name,status,destination_id',
            'items.activity.destination:id,name',
            'items.event:id,name,status',
            'items.event.destination:id,name',
            'items.service:id,name,status,destination_id',
            'items.service.destination:id,name',
            'items.booking:id,status,booking_date',
        ])->loadCount('items');

        return new AdminTripResource($trip);
    }
}

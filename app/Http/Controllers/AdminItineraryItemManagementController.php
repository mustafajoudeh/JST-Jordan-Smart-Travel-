<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ItineraryItemListRequest;
use App\Http\Resources\AdminItineraryItemResource;
use App\Models\TripItems;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminItineraryItemManagementController extends Controller
{
    private const RELATIONS = [
        'trip:id,user_id,title,start_date,end_date,status',
        'trip.user:id,first_name,last_name,email',
        'destination:id,name,status',
        'activity:id,name,status,destination_id',
        'activity.destination:id,name',
        'event:id,name,status',
        'event.destination:id,name',
        'service:id,name,status,destination_id',
        'service.destination:id,name',
        'booking:id,status,booking_date',
    ];

    public function index(ItineraryItemListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = TripItems::query()->with(self::RELATIONS);

        if (! empty($filters['trip_id'])) {
            $query->where('trip_id', $filters['trip_id']);
        }
        if (! empty($filters['traveler_id'])) {
            $query->whereHas('trip', fn ($trip) => $trip->where('user_id', $filters['traveler_id']));
        }
        if (! empty($filters['resource_type'])) {
            $query->whereNotNull($filters['resource_type'].'_id');
        }
        if (($search = trim($filters['search'] ?? '')) !== '') {
            $query->where(fn ($builder) => $builder
                ->whereHas('trip', fn ($trip) => $trip->where('title', 'like', "%{$search}%"))
                ->orWhereHas('destination', fn ($resource) => $resource->where('name', 'like', "%{$search}%"))
                ->orWhereHas('activity', fn ($resource) => $resource->where('name', 'like', "%{$search}%"))
                ->orWhereHas('event', fn ($resource) => $resource->where('name', 'like', "%{$search}%"))
                ->orWhereHas('service', fn ($resource) => $resource->where('name', 'like', "%{$search}%"))
                ->orWhereHas('trip.user', fn ($user) => $user
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$search}%"])));
        }

        $items = $query
            ->orderBy('trip_id')
            ->orderBy($filters['sort'] ?? 'day_number', $filters['direction'] ?? 'asc')
            ->orderBy('position')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return AdminItineraryItemResource::collection($items);
    }

    public function show(TripItems $itineraryItem): AdminItineraryItemResource
    {
        return new AdminItineraryItemResource($itineraryItem->load(self::RELATIONS));
    }
}

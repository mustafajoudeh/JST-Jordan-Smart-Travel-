<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\EventListRequest;
use App\Http\Requests\Admin\UpdateEventStatusRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class EventController extends Controller
{
    private const RELATIONS = [
        'governorate:id,name',
        'destination:id,name,governorate_id',
    ];

    private const COUNTS = ['tripItems', 'media'];

    public function index(EventListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Event::query()
            ->with(self::RELATIONS)
            ->withCount(self::COUNTS);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('venue_name', 'like', "%{$search}%")
                ->orWhereHas('destination', fn ($destination) => $destination->where('name', 'like', "%{$search}%"))
                ->orWhereHas('governorate', fn ($governorate) => $governorate->where('name', 'like', "%{$search}%")));
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['event_type']) && $filters['event_type'] !== 'all') {
            $query->where('event_type', $filters['event_type']);
        }

        foreach (['destination_id', 'governorate_id'] as $relationFilter) {
            if (! empty($filters[$relationFilter])) {
                $query->where($relationFilter, $filters[$relationFilter]);
            }
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('end_date', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('start_date', '<=', $filters['date_to']);
        }

        $events = $query
            ->orderBy($filters['sort'] ?? 'start_date', $filters['direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(Event $event): EventResource
    {
        return new EventResource($this->loadDetails($event));
    }

    public function updateStatus(UpdateEventStatusRequest $request, Event $event): EventResource
    {
        $event->status = $request->validated('status');
        $event->save();

        return new EventResource($this->loadDetails($event->refresh()));
    }

    private function loadDetails(Event $event): Event
    {
        return $event->load(self::RELATIONS)->loadCount(self::COUNTS);
    }
}

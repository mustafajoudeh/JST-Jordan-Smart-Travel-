<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ActivityListRequest;
use App\Http\Requests\Admin\UpdateActivityStatusRequest;
use App\Http\Resources\ActivityResource;
use App\Models\Activity;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityController extends Controller
{
    private const RELATIONS = [
        'destination:id,name,governorate_id,status',
        'destination.governorate:id,name',
        'category:id,name,kind,is_active',
    ];

    private const COUNTS = ['tripItems', 'media'];

    public function index(ActivityListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Activity::query()
            ->with(self::RELATIONS)
            ->withCount(self::COUNTS);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('destination', fn ($destination) => $destination->where('name', 'like', "%{$search}%"))
                ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%")));
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }

        foreach (['destination_id', 'category_id'] as $relationFilter) {
            if (! empty($filters[$relationFilter])) {
                $query->where($relationFilter, $filters[$relationFilter]);
            }
        }

        $activities = $query
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ActivityResource::collection($activities);
    }

    public function show(Activity $activity): ActivityResource
    {
        return new ActivityResource($this->loadDetails($activity));
    }

    public function updateStatus(UpdateActivityStatusRequest $request, Activity $activity): ActivityResource
    {
        $activity->status = $request->validated('status');
        $activity->save();

        return new ActivityResource($this->loadDetails($activity->refresh()));
    }

    private function loadDetails(Activity $activity): Activity
    {
        return $activity->load(self::RELATIONS)->loadCount(self::COUNTS);
    }
}

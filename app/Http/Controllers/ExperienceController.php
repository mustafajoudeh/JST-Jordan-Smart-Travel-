<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ExperienceListRequest;
use App\Http\Requests\Admin\UpdateExperienceStatusRequest;
use App\Http\Resources\ExperienceResource;
use App\Models\Experience;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExperienceController extends Controller
{
    private const RELATIONS = [
        'destination:id,name,governorate_id',
        'destination.governorate:id,name',
    ];

    private const COUNTS = ['favorites', 'media'];

    public function index(ExperienceListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Experience::query()
            ->with(self::RELATIONS)
            ->withCount(self::COUNTS);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('title', 'like', "%{$search}%")
                ->orWhere('body', 'like', "%{$search}%")
                ->orWhereHas('destination', fn ($destination) => $destination->where('name', 'like', "%{$search}%")));
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['destination_id'])) {
            $query->where('destination_id', $filters['destination_id']);
        }

        $experiences = $query
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ExperienceResource::collection($experiences);
    }

    public function show(Experience $experience): ExperienceResource
    {
        return new ExperienceResource($this->loadDetails($experience));
    }

    public function updateStatus(UpdateExperienceStatusRequest $request, Experience $experience): ExperienceResource
    {
        $experience->status = $request->validated('status');
        $experience->save();

        return new ExperienceResource($this->loadDetails($experience->refresh()));
    }

    private function loadDetails(Experience $experience): Experience
    {
        return $experience->load(self::RELATIONS)->loadCount(self::COUNTS);
    }
}

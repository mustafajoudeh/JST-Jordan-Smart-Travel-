<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\DestinationListRequest;
use App\Http\Requests\Admin\StoreDestinationRequest;
use App\Http\Requests\Admin\UpdateDestinationRequest;
use App\Http\Requests\Admin\UpdateDestinationStatusRequest;
use App\Http\Resources\DestinationResource;
use App\Models\Destination;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Http\Request;
use App\Enums\Role;

class DestinationController extends Controller
{
    private const COUNTS = [
        'activities',
        'events',
        'favorites',
        'experiences',
        'media',
        'services',
    ];

    public function index(DestinationListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();

        $query = Destination::query()
            ->with(['governorate', 'category'])
            ->withCount(self::COUNTS);

        if ($request->user()->role === Role::Traveler) {
            $query->where('status', 'published');
        }

        $search = trim($filters['search'] ?? '');

        if ($search !== '') {
            $query->where(fn($builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%"));
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }

        if (!empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (!empty($filters['governorate_id'])) {
            $query->where('governorate_id', $filters['governorate_id']);
        }

        $sort = in_array(
            $filters['sort'] ?? '',
            ['name', 'status', 'estimated_cost', 'updated_at'],
            true
        ) ? $filters['sort'] : 'name';

        $records = $query
            ->orderBy($sort, $filters['direction'] ?? 'asc')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return DestinationResource::collection($records);
    }

    public function store(StoreDestinationRequest $request): JsonResponse
    {
        $data = $request->validated();

        $data['created_by'] = $request->user()->id;

        $destination = Destination::create($data)
            ->load(['governorate', 'category'])
            ->loadCount(self::COUNTS);

        return (new DestinationResource($destination))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(Request $request, Destination $destination): DestinationResource
    {
        abort_if(
            $request->user()->role === Role::Traveler
            && $destination->status !== 'published',
            404
        );

        $destination->load(['governorate', 'category']);

        if ($request->user()->role !== Role::Traveler) {
            $destination->load('creator');
        }

        return new DestinationResource(
            $destination->loadCount(self::COUNTS)
        );
    }

    public function update(
        UpdateDestinationRequest $request,
        Destination $destination
    ): DestinationResource {
        $destination->update($request->validated());

        return new DestinationResource(
            $destination
                ->refresh()
                ->load(['governorate', 'category'])
                ->loadCount(self::COUNTS)
        );
    }

    public function destroy(Destination $destination): Response|JsonResponse
    {
        $dependencies = array_filter(
            $this->dependencyCounts($destination),
            fn(int $count) => $count > 0
        );

        if ($dependencies !== []) {
            return response()->json([
                'message' => 'This destination is in use and cannot be deleted yet.',
                'dependencies' => $dependencies,
            ], Response::HTTP_CONFLICT);
        }

        try {
            $destination->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'This destination is linked to other records and cannot be deleted yet.',
            ], Response::HTTP_CONFLICT);
        }

        return response()->noContent();
    }

    public function updateStatus(
        UpdateDestinationStatusRequest $request,
        Destination $destination
    ): DestinationResource|JsonResponse
    {
        abort_if(
            $destination->status === 'draft',
            422,
            'Draft destinations cannot be toggled using this action.'
        );

        $targetStatus = $request->validated('status');
        $allowedStatus = $destination->status === 'published' ? 'inactive' : 'published';

        if ($targetStatus !== $allowedStatus) {
            return response()->json([
                'message' => 'The requested destination status transition is not allowed.',
            ], Response::HTTP_CONFLICT);
        }

        $destination->update([
            'status' => $targetStatus,
        ]);

        return new DestinationResource(
            $destination
                ->refresh()
                ->load(['governorate', 'category'])
                ->loadCount(self::COUNTS)
        );
    }

    private function dependencyCounts(Destination $destination): array
    {
        return [
            'Activities' => $destination->activities()->count(),
            'Events' => $destination->events()->count(),
            'Favorites' => $destination->favorites()->count(),
            'Experiences' => $destination->experiences()->count(),
            'Media' => $destination->media()->count(),
            'Services' => $destination->services()->count(),
            'Trip Items' => $destination->tripItems()->count(),
        ];
    }
}

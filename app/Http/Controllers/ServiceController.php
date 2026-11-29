<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ServiceListRequest;
use App\Http\Requests\Admin\UpdateServiceStatusRequest;
use App\Http\Resources\ServiceResource;
use App\Models\Service;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ServiceController extends Controller
{
    private const RELATIONS = [
        'provider:id,display_name,provider_type,verification_status,status',
        'destination:id,name',
        'category:id,name',
    ];

    private const COUNTS = ['bookings', 'favorites', 'tripItems'];

    public function index(ServiceListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Service::query()
            ->with(self::RELATIONS)
            ->withCount(self::COUNTS);

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            $query->where(fn ($builder) => $builder
                ->where('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhereHas('provider', fn ($provider) => $provider->where('display_name', 'like', "%{$search}%"))
                ->orWhereHas('destination', fn ($destination) => $destination->where('name', 'like', "%{$search}%"))
                ->orWhereHas('category', fn ($category) => $category->where('name', 'like', "%{$search}%")));
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['status']);
        }

        foreach (['provider_id', 'destination_id', 'category_id'] as $relationFilter) {
            if (! empty($filters[$relationFilter])) {
                $query->where($relationFilter, $filters[$relationFilter]);
            }
        }

        $services = $query
            ->orderBy($filters['sort'] ?? 'created_at', $filters['direction'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ServiceResource::collection($services);
    }

    public function show(Service $service): ServiceResource
    {
        return new ServiceResource($this->loadDetails($service));
    }

    public function updateStatus(UpdateServiceStatusRequest $request, Service $service): ServiceResource
    {
        $targetStatus = $request->validated('status');
        $service->status = $targetStatus;
        $service->save();

        return new ServiceResource($this->loadDetails($service->refresh()));
    }

    private function loadDetails(Service $service): Service
    {
        return $service->load(self::RELATIONS)->loadCount(self::COUNTS);
    }
}

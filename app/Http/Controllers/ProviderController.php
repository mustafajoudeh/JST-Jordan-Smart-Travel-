<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\ProviderListRequest;
use App\Http\Requests\Admin\UpdateProviderVerificationRequest;
use App\Http\Resources\ProviderResource;
use App\Models\Provider;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProviderController extends Controller
{
    private const RELATIONS = [
        'user:id,first_name,last_name,email,is_active',
        'governorate:id,name',
        'category:id,name',
    ];

    public function index(ProviderListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = Provider::query()
            ->with(self::RELATIONS)
            ->withCount('services');

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            foreach (preg_split('/\s+/', $search) ?: [$search] as $term) {
                $query->where(fn ($builder) => $builder
                    ->where('display_name', 'like', "%{$term}%")
                    ->orWhere('contact_email', 'like', "%{$term}%")
                    ->orWhere('contact_phone', 'like', "%{$term}%")
                    ->orWhere('address', 'like', "%{$term}%")
                    ->orWhereHas('user', fn ($user) => $user
                        ->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")));
            }
        }

        if (($filters['verification_status'] ?? 'all') !== 'all') {
            $query->where('verification_status', $filters['verification_status']);
        }

        if (($filters['business_status'] ?? 'all') !== 'all') {
            $query->where('status', $filters['business_status']);
        }

        if (! empty($filters['governorate_id'])) {
            $query->where('governorate_id', $filters['governorate_id']);
        }

        if (! empty($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        $sort = $filters['sort'] ?? 'created_at';
        $providers = $query
            ->orderBy($sort, $filters['direction'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 10)
            ->withQueryString();

        return ProviderResource::collection($providers);
    }

    public function show(Provider $provider): ProviderResource
    {
        return new ProviderResource($this->loadDetails($provider));
    }

    public function updateVerificationStatus(
        UpdateProviderVerificationRequest $request,
        Provider $provider
    ): ProviderResource {
        $provider->verification_status = $request->validated('verification_status');
        $provider->save();

        return new ProviderResource($this->loadDetails($provider->refresh()));
    }

    private function loadDetails(Provider $provider): Provider
    {
        return $provider->load(self::RELATIONS)->loadCount('services');
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Http\Resources\UserResource;
use App\Http\Requests\Admin\AdminUserListRequest;
use App\Http\Requests\Admin\UpdateUserStatusRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function index(AdminUserListRequest $request): AnonymousResourceCollection
    {
        $filters = $request->validated();
        $query = User::query();

        $search = trim($filters['search'] ?? '');
        if ($search !== '') {
            foreach (preg_split('/\s+/', $search) as $term) {
                $query->where(fn ($builder) => $builder
                    ->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%"));
            }
        }

        if (($filters['role'] ?? 'all') !== 'all') {
            $query->where('role', $filters['role']);
        }

        if (($filters['status'] ?? 'all') !== 'all') {
            $query->where('is_active', $filters['status'] === 'active');
        }

        return UserResource::collection(
            $query->orderByDesc('created_at')
                ->paginate($filters['per_page'] ?? 10)
                ->withQueryString()
        );
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'first_name' => 'required|string|max:50',
            'last_name' => 'required|string|max:50',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'role' => 'nullable|string|in:traveler,provider,content_admin,system_admin',
            'country_code' => 'nullable|string|size:2',
            'photo_url' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:30',
            'budget_level' => 'nullable|string|in:low,medium,high',
            'trip_pace' => 'nullable|string|in:relaxed,balanced,packed',
            'group_type' => 'nullable|string|in:solo,couple,family,friends',
            'activity_level' => 'nullable|string|in:low,moderate,high',
        ]);

        $validatedData['password_hash'] = Hash::make($validatedData['password']);
        unset($validatedData['password']);

        $user = User::create($validatedData);

        return (new UserResource($user))->response()->setStatusCode(201);
        
    }

    public function show(int $id)
    {
        $user = User::findOrFail($id);
        return new UserResource($user);
    }

    public function updateStatus(UpdateUserStatusRequest $request, User $user): UserResource
    {
        $user->is_active = $request->validated('is_active');
        $user->save();

        return new UserResource($user->refresh());
    }
}

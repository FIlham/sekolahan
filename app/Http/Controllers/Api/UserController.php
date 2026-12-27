<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index(Request $request): LengthAwarePaginator
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'role' => ['nullable', Rule::enum(Role::class)],
            'is_active' => 'nullable|boolean',
        ]);

        return User::query()
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(
                fn ($w) => $w->whereLike('name', "%{$term}%")->orWhereLike('email', "%{$term}%")))
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when(isset($filters['is_active']), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->orderBy('name')->orderBy('id')->paginate(25)->withQueryString();
    }

    public function show(User $user): User
    {
        return $user;
    }

    public function store(UserRequest $request): User
    {
        return DB::transaction(function () use ($request) {
            $user = User::create($request->validated());
            $this->audit->log($request->user(), 'user.created', "user:{$user->id}", ['role' => $user->role]);

            return $user;
        });
    }

    public function update(UserRequest $request, User $user): User
    {
        return DB::transaction(function () use ($request, $user) {
            $before = $user->only(['role', 'is_active']);
            $user->update($request->validated());

            if ($user->wasChanged('password') || ! $user->is_active) {
                $user->tokens()->delete();
            }

            if ($user->wasChanged()) {
                $this->audit->log($request->user(), 'user.updated', "user:{$user->id}", [
                    'fields' => array_keys(Arr::except($user->getChanges(), 'updated_at')),
                    'from' => $before,
                    'to' => $user->only(['role', 'is_active']),
                ]);
            }

            return $user;
        });
    }
}

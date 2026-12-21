<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/** Admin only (see routes): manage accounts and roles. */
class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'role' => ['nullable', Rule::enum(UserRole::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $users = User::query()
            ->when($validated['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($validated['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return UserResource::collection($users);
    }

    public function updateRole(Request $request, User $user): UserResource
    {
        $validated = $request->validate(['role' => ['required', Rule::enum(UserRole::class)]]);

        if ($user->is($request->user())) {
            throw new BusinessRuleException('Bạn không thể tự thay đổi quyền của chính mình.');
        }

        // role is not mass assignable on purpose: it is only ever set here, explicitly
        $user->role = UserRole::from($validated['role']);
        $user->save();

        return UserResource::make($user);
    }
}

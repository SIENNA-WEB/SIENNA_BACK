<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEmployeeRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UpdateUserRoleRequest;
use App\Http\Requests\UpdateUserStatusRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'search' => ['sometimes', 'string', 'max:100'],
            'role' => ['sometimes', 'in:customer,employee,admin'],
            'active' => ['sometimes', 'in:0,1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::with('role');

        if (!empty($data['search'])) {
            $search = $data['search'];

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (isset($data['role'])) {
            $query->whereHas(
                'role',
                fn ($q) => $q->where('name', $data['role'])
            );
        }

        if (isset($data['active'])) {
            $query->where('active', (bool) $data['active']);
        }

        $users = $query->orderByDesc('id')
            ->paginate($data['per_page'] ?? 15);

        return response()->json([
            'items' => $users->getCollection()
                ->map(fn ($user) => $this->userData($user)),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    public function show(int $id)
    {
        $user = User::with('role')->findOrFail($id);

        return response()->json(
            $this->userData($user)
        );
    }

    public function store(StoreEmployeeRequest $request)
    {
        $role = Role::where('name', 'employee')->firstOrFail();

        $user = new User($request->validated());

        $user->role()->associate($role);
        $user->active = true;
        $user->save();

        return response()->json([
            'message' => 'Empleado creado correctamente.',
            'user' => $this->userData($user),
        ], 201);
    }

    public function update(UpdateUserRequest $request, int $id)
    {
        return DB::transaction(function () use ($request, $id) {

            $user = User::lockForUpdate()->findOrFail($id);

            $user->fill($request->validated());

            $emailChanged = $user->isDirty('email');

            if ($emailChanged) {
                $user->email_verified_at = null;
            }

            $user->save();

            if ($emailChanged) {
                $user->tokens()->delete();
            }

            return response()->json([
                'message' => 'Usuario actualizado correctamente.',
                'user' => $this->userData($user),
            ]);
        });
    }

    public function updateRole(
        UpdateUserRoleRequest $request,
        int $id
    ) {
        abort_if(
            (int) $request->user()->id === $id,
            403,
            'No puedes modificar tu propio rol.'
        );

        return DB::transaction(function () use ($request, $id) {

            $user = User::lockForUpdate()->findOrFail($id);

            $role = Role::where(
                'name',
                $request->validated('role')
            )->firstOrFail();

            if ((int) $user->role_id !== (int) $role->id) {
                $user->role()->associate($role);
                $user->save();

                $user->tokens()->delete();
            }

            return response()->json([
                'message' => 'Rol actualizado correctamente.',
                'user' => $this->userData($user),
            ]);
        });
    }

    public function updateStatus(
        UpdateUserStatusRequest $request,
        int $id
    ) {
        $active = (bool) $request->validated('active');

        abort_if(
            (int) $request->user()->id === $id && !$active,
            403,
            'No puedes desactivar tu propia cuenta.'
        );

        return DB::transaction(function () use ($id, $active) {

            $user = User::lockForUpdate()->findOrFail($id);

            $user->active = $active;
            $user->save();

            if (!$active) {
                $user->tokens()->delete();
            }

            return response()->json([
                'message' => 'Estado actualizado correctamente.',
                'user' => $this->userData($user),
            ]);
        });
    }

    private function userData(User $user): array
    {
        $user->loadMissing('role');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'last_name' => $user->last_name,
            'second_last_name' => $user->second_last_name,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role->name,
            'active' => $user->active,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ResetUserPasswordRequest;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $role = UserRole::tryFrom((string) $request->query('role', ''));
        $status = $request->query('status');
        $status = in_array($status, ['aktif', 'nonaktif'], true) ? $status : null;

        $users = User::query()
            ->when($role, fn (Builder $query, UserRole $value) => $query->where('role', $value->value))
            ->when($status === 'aktif', fn (Builder $query) => $query->where('aktif', true))
            ->when($status === 'nonaktif', fn (Builder $query) => $query->where('aktif', false))
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'selectedRole' => $role?->value,
            'selectedStatus' => $status,
            'hasFilters' => $role !== null || $status !== null,
        ]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        User::create($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('Akun berhasil dibuat.'));
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user,
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        $data['aktif'] = $request->boolean('aktif');

        if ($this->wouldRemoveLastAdmin($user, (string) $data['role'], (bool) $data['aktif'])) {
            throw ValidationException::withMessages([
                'role' => __('Admin terakhir tidak dapat diturunkan perannya atau dinonaktifkan.'),
            ]);
        }

        $user->update($data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', __('Akun berhasil diperbarui.'));
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $user->update([
            'password' => (string) $request->validated('password'),
        ]);

        return redirect()
            ->route('admin.users.edit', $user)
            ->with('success', __('Kata sandi akun berhasil direset.'));
    }

    private function wouldRemoveLastAdmin(User $user, string $newRole, bool $newActive): bool
    {
        $keepsAdminAccess = $newRole === UserRole::Admin->value && $newActive;

        if (! $user->hasRole(UserRole::Admin) || $keepsAdminAccess) {
            return false;
        }

        return User::query()
            ->where('role', UserRole::Admin->value)
            ->where('aktif', true)
            ->whereKeyNot($user->getKey())
            ->doesntExist();
    }
}

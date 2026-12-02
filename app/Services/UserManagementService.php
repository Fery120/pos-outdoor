<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * @param  array{name: string, email: string, password: string, role: string, is_active: bool}  $data
     */
    public function create(array $data): User
    {
        return User::create($data);
    }

    /**
     * @param  array{name: string, email: string, role: string, is_active: bool, password?: string|null}  $data
     */
    public function update(User $target, User $actor, array $data): void
    {
        DB::transaction(function () use ($target, $actor, $data): void {
            $this->lockActiveAdmins();
            $this->ensureActorIsActiveAdmin($actor);

            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if ($lockedTarget->is($actor) && (! $data['is_active'] || $data['role'] !== 'admin')) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak dapat menonaktifkan diri sendiri atau mengubah peran admin akun sendiri.',
                ]);
            }

            $becomesInactiveAdmin = $lockedTarget->role?->value === 'admin'
                && $lockedTarget->is_active
                && (! $data['is_active'] || $data['role'] !== 'admin');

            if ($becomesInactiveAdmin && $this->activeAdminCount() <= 1) {
                throw ValidationException::withMessages([
                    'user' => 'Minimal harus ada satu admin aktif.',
                ]);
            }

            $lockedTarget->fill($data)->save();
        }, attempts: 3);
    }

    public function deactivate(User $target, User $actor): void
    {
        DB::transaction(function () use ($target, $actor): void {
            $this->lockActiveAdmins();
            $this->ensureActorIsActiveAdmin($actor);
            $lockedTarget = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if ($lockedTarget->is($actor)) {
                throw ValidationException::withMessages([
                    'user' => 'Anda tidak dapat menonaktifkan akun sendiri.',
                ]);
            }

            if ($lockedTarget->role?->value === 'admin' && $lockedTarget->is_active && $this->activeAdminCount() <= 1) {
                throw ValidationException::withMessages([
                    'user' => 'Minimal harus ada satu admin aktif.',
                ]);
            }

            $lockedTarget->update(['is_active' => false]);
        }, attempts: 3);
    }

    private function lockActiveAdmins(): void
    {
        User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);
    }

    private function activeAdminCount(): int
    {
        return User::query()
            ->where('role', UserRole::Admin->value)
            ->where('is_active', true)
            ->count();
    }

    private function ensureActorIsActiveAdmin(User $actor): void
    {
        $isActiveAdmin = User::query()
            ->whereKey($actor->getKey())
            ->where('role', 'admin')
            ->where('is_active', true)
            ->exists();

        if (! $isActiveAdmin) {
            throw new AuthorizationException('Akun admin aktif diperlukan untuk mengelola pengguna.');
        }
    }
}

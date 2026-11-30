<?php

namespace App\Policies\Concerns;

use App\Models\User;

/**
 * Aturan bersama untuk data master kos (kos, tipe kamar, kamar, fasilitas):
 * semua aksi butuh permission "kos.manage". Superadmin lolos lewat Gate::before.
 */
trait ManagesKos
{
    public function viewAny(User $user): bool
    {
        return $user->can('kos.manage');
    }

    public function view(User $user, mixed $model = null): bool
    {
        return $user->can('kos.manage');
    }

    public function create(User $user): bool
    {
        return $user->can('kos.manage');
    }

    public function update(User $user, mixed $model = null): bool
    {
        return $user->can('kos.manage');
    }

    public function delete(User $user, mixed $model = null): bool
    {
        return $user->can('kos.manage');
    }
}

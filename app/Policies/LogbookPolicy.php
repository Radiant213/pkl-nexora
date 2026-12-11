<?php

namespace App\Policies;

use App\Models\Logbook;
use App\Models\User;

class LogbookPolicy
{
    /**
     * Seluruh anggota dapat menambahkan logbook.
     */
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Pemilik maupun admin dapat mengubah logbook (misalnya untuk perbaikan data yang nyangkut).
     */
    public function update(User $user, Logbook $logbook): bool
    {
        return $user->isAdmin() || $logbook->user_id === $user->id;
    }

    /**
     * Pemilik maupun admin dapat menghapus logbook (misalnya untuk pembersihan data yang nyangkut).
     */
    public function delete(User $user, Logbook $logbook): bool
    {
        return $user->isAdmin() || $logbook->user_id === $user->id;
    }
}

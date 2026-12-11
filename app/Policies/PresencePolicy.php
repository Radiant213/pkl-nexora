<?php

namespace App\Policies;

use App\Models\Presence;
use App\Models\User;

class PresencePolicy
{
    /**
     * Pemilik maupun admin dapat mengubah data presensi (misalnya untuk perbaikan data yang nyangkut).
     */
    public function update(User $user, Presence $presence): bool
    {
        return $user->isAdmin() || $presence->user_id === $user->id;
    }

    /**
     * Admin dapat menghapus data presensi yang nyangkut.
     */
    public function delete(User $user, Presence $presence): bool
    {
        return $user->isAdmin();
    }
}

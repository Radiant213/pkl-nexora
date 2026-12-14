<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    /**
     * Seluruh anggota PKL aktif dapat mengakses papan catatan.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Catatan pribadi hanya boleh dilihat oleh pemiliknya (admin sekalipun tidak boleh).
     */
    public function view(User $user, Note $note): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($note->isPrivate()) {
            return $note->user_id === $user->id;
        }

        return true;
    }

    /**
     * Seluruh anggota PKL aktif dapat membuat catatan.
     */
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Catatan pribadi hanya dapat diedit pemilik; catatan tim dapat diedit pemilik atau admin.
     */
    public function update(User $user, Note $note): bool
    {
        return $this->canManage($user, $note);
    }

    /**
     * Catatan pribadi hanya dapat dihapus pemilik; catatan tim dapat dihapus pemilik atau admin.
     */
    public function delete(User $user, Note $note): bool
    {
        return $this->canManage($user, $note);
    }

    /**
     * Catatan pribadi hanya dapat di-pin pemilik; catatan tim dapat di-pin pemilik atau admin.
     */
    public function pin(User $user, Note $note): bool
    {
        return $this->canManage($user, $note);
    }

    private function canManage(User $user, Note $note): bool
    {
        if (! $user->is_active) {
            return false;
        }

        if ($note->isPrivate()) {
            return $note->user_id === $user->id;
        }

        return $user->isAdmin() || $note->user_id === $user->id;
    }
}

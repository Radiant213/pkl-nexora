<?php

namespace App\Policies;

use App\Models\Note;
use App\Models\User;

class NotePolicy
{
    /**
     * Seluruh anggota PKL aktif dapat membuat catatan.
     */
    public function create(User $user): bool
    {
        return $user->is_active;
    }

    /**
     * Hanya pembuat catatan atau admin yang dapat mengedit.
     */
    public function update(User $user, Note $note): bool
    {
        return $user->isAdmin() || $note->user_id === $user->id;
    }

    /**
     * Hanya pembuat catatan atau admin yang dapat menghapus.
     */
    public function delete(User $user, Note $note): bool
    {
        return $user->isAdmin() || $note->user_id === $user->id;
    }

    /**
     * Hanya pembuat catatan atau admin yang dapat pin/unpin.
     */
    public function pin(User $user, Note $note): bool
    {
        return $user->isAdmin() || $note->user_id === $user->id;
    }
}

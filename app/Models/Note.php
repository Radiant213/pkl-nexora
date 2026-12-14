<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['judul', 'isi', 'kategori', 'visibility', 'foto', 'is_pinned', 'notified_at'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

    public const VISIBILITY_SHARED = 'shared';

    public const VISIBILITY_PRIVATE = 'private';

    /**
     * Pilihan visibilitas catatan PKL.
     *
     * @var list<string>
     */
    public const VISIBILITIES = [
        self::VISIBILITY_SHARED,
        self::VISIBILITY_PRIVATE,
    ];

    /**
     * Pilihan kategori standar untuk catatan PKL.
     *
     * @var list<string>
     */
    public const KATEGORI = [
        'Umum',
        'Tugas',
        'Info Pembimbing',
        'Penting',
    ];

    protected function casts(): array
    {
        return [
            'is_pinned' => 'boolean',
            'notified_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (Note $note): void {
            if ($note->foto) {
                Storage::disk('public')->delete($note->foto);
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<Note>  $query
     */
    public function scopeShared(Builder $query): void
    {
        $query->where('visibility', self::VISIBILITY_SHARED);
    }

    /**
     * @param  Builder<Note>  $query
     */
    public function scopePrivateFor(Builder $query, User|int $user): void
    {
        $userId = $user instanceof User ? $user->id : $user;

        $query->where('visibility', self::VISIBILITY_PRIVATE)
            ->where('user_id', $userId);
    }

    /**
     * Menampilkan catatan tim dan catatan pribadi milik pengguna terkait.
     *
     * @param  Builder<Note>  $query
     */
    public function scopeVisibleTo(Builder $query, User|int $user): void
    {
        $userId = $user instanceof User ? $user->id : $user;

        $query->where(function (Builder $q) use ($userId): void {
            $q->where('visibility', self::VISIBILITY_SHARED)
                ->orWhere(function (Builder $priv) use ($userId): void {
                    $priv->where('visibility', self::VISIBILITY_PRIVATE)
                        ->where('user_id', $userId);
                });
        });
    }

    public function isPrivate(): bool
    {
        return $this->visibility === self::VISIBILITY_PRIVATE;
    }

    public function isShared(): bool
    {
        return ! $this->isPrivate();
    }

    public function fotoUrl(): ?string
    {
        return $this->foto ? Storage::disk('public')->url($this->foto) : null;
    }

    public static function kategoriBadgeClass(?string $kategori): string
    {
        return match ($kategori) {
            'Penting' => 'badge-soft-danger',
            'Info Pembimbing' => 'badge-soft-purple',
            'Tugas' => 'badge-soft-warning',
            default => 'badge-soft-info',
        };
    }
}

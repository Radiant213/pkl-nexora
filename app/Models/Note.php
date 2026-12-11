<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['judul', 'isi', 'kategori', 'foto', 'is_pinned'])]
class Note extends Model
{
    /** @use HasFactory<NoteFactory> */
    use HasFactory;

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

<?php

namespace App\Models;

use App\Models\Concerns\HasTanggal;
use App\StatusPresensi;
use Carbon\CarbonInterface;
use Database\Factories\PresenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Presence extends Model
{
    /** @use HasFactory<PresenceFactory> */
    use HasFactory, HasTanggal;

    protected $fillable = [
        'tanggal',
        'jam_masuk',
        'foto_masuk',
        'jam_pulang',
        'foto_pulang',
        'status',
        'keterangan',
    ];

    protected static function booted(): void
    {
        static::deleting(function (Presence $presence): void {
            $presence->hapusFoto();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => StatusPresensi::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sudahCheckOut(): bool
    {
        return $this->jam_pulang !== null;
    }

    public function jamMasukSingkat(): ?string
    {
        return $this->jam_masuk ? substr($this->jam_masuk, 0, 5) : null;
    }

    public function jamPulangSingkat(): ?string
    {
        return $this->jam_pulang ? substr($this->jam_pulang, 0, 5) : null;
    }

    public function fotoMasukUrl(): ?string
    {
        return $this->foto_masuk ? Storage::disk('public')->url($this->foto_masuk) : null;
    }

    public function fotoPulangUrl(): ?string
    {
        return $this->foto_pulang ? Storage::disk('public')->url($this->foto_pulang) : null;
    }

    public function hapusFoto(): void
    {
        $paths = array_values(array_filter([$this->foto_masuk, $this->foto_pulang]));

        if ($paths !== []) {
            Storage::disk('public')->delete($paths);
        }
    }

    /**
     * Tandai peserta aktif yang belum memiliki presensi pada tanggal tertentu sebagai "Tanpa Keterangan".
     * Hanya berlaku untuk hari kerja dan tanggal yang tidak berada di masa depan.
     *
     * @return int Jumlah peserta yang ditandai.
     */
    public static function tandaiTanpaKeterangan(CarbonInterface $tanggal): int
    {
        if ($tanggal->isFuture() && ! $tanggal->isToday()) {
            return 0;
        }

        if (! Setting::isHariKerja($tanggal)) {
            return 0;
        }

        $tanggalString = $tanggal->toDateString();

        $pesertaTanpaPresensi = User::query()
            ->peserta()
            ->aktif()
            ->whereDoesntHave('presences', fn ($q) => $q->whereDate('tanggal', $tanggalString))
            ->get();

        foreach ($pesertaTanpaPresensi as $peserta) {
            $peserta->presences()->firstOrCreate(
                ['tanggal' => $tanggalString],
                ['status' => StatusPresensi::TanpaKeterangan, 'keterangan' => 'Tidak melakukan presensi'],
            );
        }

        return $pesertaTanpaPresensi->count();
    }
}

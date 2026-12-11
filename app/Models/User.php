<?php

namespace App\Models;

use App\Role;
use App\StatusPresensi;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'username', 'email', 'google_id', 'avatar', 'password', 'role', 'is_active', 'bidang_id', 'asal_instansi', 'nomor_induk', 'tanggal_terdaftar'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'tanggal_terdaftar' => 'date',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isPeserta(): bool
    {
        return $this->role === Role::Peserta;
    }

    public function bidang(): BelongsTo
    {
        return $this->belongsTo(Bidang::class);
    }

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class);
    }

    public function presences(): HasMany
    {
        return $this->hasMany(Presence::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }

    public function presensiHariIni(): HasOne
    {
        return $this->hasOne(Presence::class)->whereDate('tanggal', today());
    }

    /**
     * Bidang penempatan peserta, jatuh ke bidang default bila belum diatur.
     */
    public function bidangPenempatan(): Bidang
    {
        return $this->bidang ?? Bidang::default();
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopePeserta(Builder $query): void
    {
        $query->where('role', Role::Peserta);
    }

    /**
     * @param  Builder<User>  $query
     */
    public function scopeAktif(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Anggota aktif lain yang memiliki email valid untuk menerima notifikasi.
     *
     * @param  Builder<User>  $query
     */
    public function scopePenerimaNotifikasiLain(Builder $query, self $pengirim): void
    {
        $query->aktif()
            ->where('id', '!=', $pengirim->id)
            ->whereNotNull('email')
            ->where('email', '!=', '');
    }

    /**
     * Menambahkan jumlah tiap status presensi dalam rentang tanggal sebagai *_count.
     *
     * @param  Builder<User>  $query
     */
    public function scopeWithRekapPresensi(Builder $query, CarbonInterface $dari, CarbonInterface $sampai): void
    {
        $rentang = [$dari->toDateString(), $sampai->toDateString()];

        $query->withCount([
            'presences as hadir_count' => fn (Builder $q) => $q->whereBetween('tanggal', $rentang)->where('status', StatusPresensi::Hadir),
            'presences as terlambat_count' => fn (Builder $q) => $q->whereBetween('tanggal', $rentang)->where('status', StatusPresensi::Terlambat),
            'presences as izin_count' => fn (Builder $q) => $q->whereBetween('tanggal', $rentang)->where('status', StatusPresensi::Izin),
            'presences as sakit_count' => fn (Builder $q) => $q->whereBetween('tanggal', $rentang)->where('status', StatusPresensi::Sakit),
            'presences as tanpa_keterangan_count' => fn (Builder $q) => $q->whereBetween('tanggal', $rentang)->where('status', StatusPresensi::TanpaKeterangan),
        ]);
    }

    /**
     * Inisial nama untuk avatar.
     */
    public function inisial(): string
    {
        return collect(explode(' ', trim($this->name)))
            ->filter()
            ->take(2)
            ->map(fn (string $kata) => mb_strtoupper(mb_substr($kata, 0, 1)))
            ->implode('');
    }
}

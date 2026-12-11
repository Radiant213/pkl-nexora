<?php

namespace App\Models;

use Database\Factories\BidangFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bidang extends Model
{
    /** @use HasFactory<BidangFactory> */
    use HasFactory;

    protected $fillable = ['nama_bidang'];

    public function logbooks(): HasMany
    {
        return $this->hasMany(Logbook::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Bidang penempatan default (Bidang Aplikasi Informatika).
     */
    public static function default(): self
    {
        return static::firstOrCreate(['nama_bidang' => config('pkl.default_bidang')]);
    }

    /**
     * Mengembalikan 4 bidang resmi sesuai urutan yang ditentukan pada config/pkl.php.
     *
     * @return Collection<int, Bidang>
     */
    public static function daftarResmi(): Collection
    {
        $urutan = config('pkl.bidangs');

        foreach ($urutan as $nama) {
            static::firstOrCreate(['nama_bidang' => $nama]);
        }

        return static::whereIn('nama_bidang', $urutan)
            ->get()
            ->sortBy(fn (self $bidang) => array_search($bidang->nama_bidang, $urutan, true))
            ->values();
    }
}

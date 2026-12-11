<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Pengaturan aplikasi berbentuk key-value (jam kerja, toleransi, hari kerja).
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /**
     * Nilai cadangan bila baris pengaturan belum ada.
     *
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'jam_masuk' => '07:15',
        'jam_pulang' => '14:00',
        'toleransi_terlambat' => '0',
        'hari_kerja' => '1,2,3,4,5',
    ];

    /**
     * Nama hari ISO (1 = Senin ... 7 = Minggu).
     *
     * @var array<int, string>
     */
    public const NAMA_HARI = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public static function nilai(string $key): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? self::DEFAULTS[$key] ?? null;
    }

    /**
     * @param  array<string, string|int|null>  $values
     */
    public static function simpan(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        }
    }

    public static function jamMasuk(): string
    {
        return static::nilai('jam_masuk');
    }

    public static function jamPulang(): string
    {
        return static::nilai('jam_pulang');
    }

    public static function toleransiTerlambat(): int
    {
        return (int) static::nilai('toleransi_terlambat');
    }

    /**
     * @return list<int>
     */
    public static function hariKerja(): array
    {
        return collect(explode(',', (string) static::nilai('hari_kerja')))
            ->filter(fn (string $hari) => $hari !== '')
            ->map(fn (string $hari) => (int) $hari)
            ->values()
            ->all();
    }

    public static function isHariKerja(CarbonInterface $tanggal): bool
    {
        return in_array($tanggal->dayOfWeekIso, static::hariKerja(), true);
    }

    /**
     * Batas waktu check-in sebelum dianggap terlambat (jam masuk + toleransi).
     */
    public static function batasTerlambat(CarbonInterface $tanggal): Carbon
    {
        return Carbon::parse($tanggal->toDateString().' '.static::jamMasuk())
            ->addMinutes(static::toleransiTerlambat());
    }

    public static function isTerlambat(CarbonInterface $waktu): bool
    {
        return $waktu->greaterThan(static::batasTerlambat($waktu));
    }

    /**
     * Check-out hanya dapat dilakukan mulai dari jam pulang yang dikonfigurasi ke atas.
     */
    public static function bisaCheckOut(CarbonInterface $waktu): bool
    {
        $jamPulang = Carbon::parse($waktu->toDateString().' '.static::jamPulang(), $waktu->getTimezone());

        return $waktu->greaterThanOrEqualTo($jamPulang);
    }

    /**
     * Jumlah hari kerja dalam rentang (tidak menghitung hari setelah hari ini).
     */
    public static function jumlahHariKerja(CarbonInterface $dari, CarbonInterface $sampai): int
    {
        $akhir = $sampai->copy()->min(today());

        if ($akhir->lessThan($dari)) {
            return 0;
        }

        $hariKerja = static::hariKerja();

        return collect(CarbonPeriod::create($dari->copy()->startOfDay(), $akhir->copy()->startOfDay()))
            ->filter(fn (CarbonInterface $hari) => in_array($hari->dayOfWeekIso, $hariKerja, true))
            ->count();
    }
}

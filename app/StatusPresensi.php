<?php

namespace App;

enum StatusPresensi: string
{
    case Hadir = 'Hadir';
    case Terlambat = 'Terlambat';
    case Izin = 'Izin';
    case Sakit = 'Sakit';
    case TanpaKeterangan = 'Tanpa Keterangan';

    /**
     * Status yang dihitung sebagai "masuk kerja".
     *
     * @return list<self>
     */
    public static function hadir(): array
    {
        return [self::Hadir, self::Terlambat];
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Hadir => 'badge-soft-success',
            self::Terlambat => 'badge-soft-warning',
            self::Izin => 'badge-soft-info',
            self::Sakit, self::TanpaKeterangan => 'badge-soft-danger',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Hadir => 'bi-check-circle',
            self::Terlambat => 'bi-alarm',
            self::Izin => 'bi-envelope-paper',
            self::Sakit => 'bi-bandaid',
            self::TanpaKeterangan => 'bi-x-circle',
        };
    }

    public function singkatan(): string
    {
        return match ($this) {
            self::Hadir => 'H',
            self::Terlambat => 'T',
            self::Izin => 'I',
            self::Sakit => 'S',
            self::TanpaKeterangan => 'A',
        };
    }
}

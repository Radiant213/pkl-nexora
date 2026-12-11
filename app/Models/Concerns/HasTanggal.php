<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;

/**
 * Kolom `tanggal` selalu disimpan sebagai Y-m-d (tanpa jam) dan dibaca sebagai Carbon.
 */
trait HasTanggal
{
    protected function tanggal(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value) => $value ? Carbon::parse($value)->startOfDay() : null,
            set: fn (mixed $value) => $value ? Carbon::parse($value)->toDateString() : null,
        );
    }
}

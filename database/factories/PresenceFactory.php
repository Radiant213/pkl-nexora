<?php

namespace Database\Factories;

use App\Models\Presence;
use App\Models\User;
use App\StatusPresensi;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presence>
 */
class PresenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tanggal' => today()->toDateString(),
            'jam_masuk' => '07:15:00',
            'jam_pulang' => null,
            'status' => StatusPresensi::Hadir,
            'keterangan' => null,
        ];
    }

    public function terlambat(): static
    {
        return $this->state(fn (): array => [
            'jam_masuk' => '08:10:00',
            'status' => StatusPresensi::Terlambat,
        ]);
    }

    public function status(StatusPresensi $status): static
    {
        return $this->state(fn (): array => [
            'jam_masuk' => in_array($status, StatusPresensi::hadir(), true) ? '07:15:00' : null,
            'status' => $status,
        ]);
    }
}

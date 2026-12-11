<?php

namespace Database\Factories;

use App\Models\Bidang;
use App\Models\Logbook;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Logbook>
 */
class LogbookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'tanggal' => fake()->dateTimeBetween('-1 month')->format('Y-m-d'),
            'bidang_id' => fn () => Bidang::default()->id,
            'judul_kegiatan' => fake()->sentence(4),
            'deskripsi_kegiatan' => fake()->paragraph(),
            'status' => 'Selesai',
        ];
    }

    public function proses(): static
    {
        return $this->state(fn (): array => ['status' => 'Proses']);
    }

    /**
     * Logbook lama yang dibuat sebelum ada sistem akun.
     */
    public function tanpaPemilik(): static
    {
        return $this->state(fn (): array => ['user_id' => null]);
    }
}

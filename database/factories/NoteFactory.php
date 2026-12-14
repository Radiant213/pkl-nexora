<?php

namespace Database\Factories;

use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Note>
 */
class NoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'judul' => fake()->sentence(4),
            'isi' => fake()->paragraph(2),
            'kategori' => fake()->randomElement(Note::KATEGORI),
            'visibility' => Note::VISIBILITY_SHARED,
            'foto' => null,
            'is_pinned' => false,
            'notified_at' => null,
        ];
    }

    public function pinned(): static
    {
        return $this->state(fn (): array => ['is_pinned' => true]);
    }

    public function private(): static
    {
        return $this->state(fn (): array => [
            'visibility' => Note::VISIBILITY_PRIVATE,
            'notified_at' => null,
        ]);
    }

    public function notified(): static
    {
        return $this->state(fn (): array => ['notified_at' => now()]);
    }
}

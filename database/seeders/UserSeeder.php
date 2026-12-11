<?php

namespace Database\Seeders;

use App\Models\Bidang;
use App\Models\User;
use App\Role;
use Illuminate\Database\Seeder;

/**
 * Membuat lima akun whitelist anggota PKL Diskominfo Banyumas (4 peserta + 1 admin).
 */
class UserSeeder extends Seeder
{
    /**
     * @var list<array{username: string, name: string, email: string, role: Role}>
     */
    private const ANGGOTA = [
        [
            'username' => 'afriza',
            'name' => 'Afriza Nur Aini',
            'email' => 'afrizanuraini65@gmail.com',
            'role' => Role::Peserta,
        ],
        [
            'username' => 'ahmad',
            'name' => 'Ahmad Syihabullail Fakhrullah',
            'email' => 'fakhrulkunn@gmail.com',
            'role' => Role::Peserta,
        ],
        [
            'username' => 'mikail',
            'name' => 'Mikail Zabir Widodo',
            'email' => 'mikailzabir@gmail.com',
            'role' => Role::Peserta,
        ],
        [
            'username' => 'kiara',
            'name' => 'Kiara Anindita',
            'email' => 'ditakiara27@gmail.com',
            'role' => Role::Peserta,
        ],
        [
            'username' => 'galang',
            'name' => "Galang Ma'ruf Sherinian",
            'email' => 'galangmaruff1@gmail.com',
            'role' => Role::Admin,
        ],
    ];

    public function run(): void
    {
        $password = config('pkl.seed_password');
        $bidangId = Bidang::default()->id;

        foreach (self::ANGGOTA as $data) {
            $user = User::query()
                ->where('username', $data['username'])
                ->orWhere('email', $data['email'])
                ->first();

            if ($user === null) {
                User::create([
                    'username' => $data['username'],
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'password' => $password,
                    'role' => $data['role'],
                    'is_active' => true,
                    'bidang_id' => $bidangId,
                ]);

                continue;
            }

            $user->forceFill([
                'email' => $user->email ?: $data['email'],
                'role' => $data['role'],
            ])->save();
        }
    }
}

<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed akun demo untuk setiap peran.
     */
    public function run(): void
    {
        $accounts = [
            ['username' => 'admin', 'nama_lengkap' => 'Admin Demo', 'role' => UserRole::Admin],
            ['username' => 'pemesan', 'nama_lengkap' => 'Pemesan Demo', 'role' => UserRole::Pemesan],
            ['username' => 'kasir', 'nama_lengkap' => 'Kasir Demo', 'role' => UserRole::Kasir],
            ['username' => 'dapur', 'nama_lengkap' => 'Dapur Demo', 'role' => UserRole::Dapur],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['username' => $account['username']],
                [
                    'nama_lengkap' => $account['nama_lengkap'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'no_kontak' => null,
                ],
            );
        }

        $this->call(MenuItemSeeder::class);
    }
}

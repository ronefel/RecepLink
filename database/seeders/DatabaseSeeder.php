<?php

namespace Database\Seeders;

use App\Models\Guiche;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@receplink.local'],
            [
                'name' => 'Administrador RecepLink',
                'role' => User::ROLE_ADMIN,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        $atendente = User::query()->updateOrCreate(
            ['email' => 'atendente@receplink.local'],
            [
                'name' => 'Maria Oliveira',
                'role' => User::ROLE_ATENDENTE,
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        );

        Guiche::query()->updateOrCreate(
            ['slug' => 'guiche-01'],
            [
                'name' => 'Guichê 01',
                'is_active' => true,
                'current_user_id' => $atendente->id,
                'receiving_until' => null,
            ],
        );

        Guiche::query()->updateOrCreate(
            ['slug' => 'guiche-02'],
            [
                'name' => 'Guichê 02',
                'is_active' => true,
                'current_user_id' => null,
                'receiving_until' => null,
            ],
        );
    }
}

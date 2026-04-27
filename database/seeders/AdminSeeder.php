<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $user = User::updateOrCreate(
            ['email' => 'admin@pma.com'],
            [
                'name'     => 'Admin Principal',
                'password' => Hash::make('password'),
                'role'     => 'admin',
            ]
        );

        Admin::updateOrCreate(
            ['user_id' => $user->id],
            ['admin_id' => 'ADMIN001']
        );
    }
}


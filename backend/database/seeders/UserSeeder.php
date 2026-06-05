<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['name' => 'admin'],
            [
                'email'    => 'admin@gmail.com',
                'password' => Hash::make('adminn'),
                'role'     => 'admin',
            ]
        );

        User::updateOrCreate(
            ['name' => 'kasir'],
            [
                'email'    => 'kasir@gmail.com',
                'password' => Hash::make('kasir'),
                'role'     => 'kasir',
            ]
        );
    }
}

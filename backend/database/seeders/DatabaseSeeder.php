<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        // Membuat user sesuai pilihan user
        User::create([
            'name' => 'admin',
            'email' => 'admin@gmail.com',
            'password' => bcrypt('adminn'),
            'role' => 'admin',
        ]);

        User::create([
            'name' => 'kasir',
            'email' => 'kasir@gmail.com',
            'password' => bcrypt('kasir'),
            'role' => 'kasir',
        ]);

        // Seed categories dan menus - KOSONG sampai input manual di web
        $this->call([
            CategorySeeder::class,
            MenuSeeder::class,
        ]);

        // Seed default tables (Meja 1-5)
        for ($i = 1; $i <= 5; $i++) {
            \App\Models\RestaurantTable::updateOrCreate(
                ['table_number' => $i],
                [
                    'status' => 'available',
                    'qr_url' => 'http://localhost:3000/order?table=' . $i
                ]
            );
        }
    }
}

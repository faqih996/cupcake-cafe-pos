<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::create([
            'name' => 'Super Admin',
            'email' => 'superadmin@cupcake.com',
            'password' => bcrypt('admin123'),
        ])->assignRole('super-admin');

        User::create([
            'name' => 'Cashier',
            'email' => 'cashier@cupcake.com',
            'password' => bcrypt('cashier123'),
        ])->assignRole('cashier');
    }
}

<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'TriShiftAdmin_'],
            [
                'name' => 'TriShift Administrator',
                'email' => 'TriShiftAdmin.1@gmail.com',
                'password' => 'AdminTriShift#@123',
                'role' => 'admin',
                'is_active' => true,
            ]
        );

         User::firstOrCreate(
            ['username' => 'TriShiftDriver'],
            [
                'name' => 'Test Driver',
                'email' => 'trishiftdriver@gmail.com',
                'password' => 'DriverTriShift#123',
                'role' => 'driver',
                'is_active' => true,
            ]
        );
    }
}


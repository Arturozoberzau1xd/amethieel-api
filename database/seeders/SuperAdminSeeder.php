<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            [
                'email' => config('admin.super_admin.email'),
            ],
            [
                'name' => config('admin.super_admin.name'),
                'password' => Hash::make(
                    config('admin.super_admin.password')
                ),
                'role' => 'super_admin',
            ]
        );
    }
}
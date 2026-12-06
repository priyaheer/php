<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('admin.email');
        $password = config('admin.password');
        $username = config('admin.username');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('Set ADMIN_EMAIL and ADMIN_PASSWORD before seeding the administrator.');
        }

        Admin::updateOrCreate(
            ['email' => strtolower($email)],
            [
                'name' => config('admin.name'),
                'username' => is_string($username) && $username !== '' ? strtolower($username) : null,
                'password' => Hash::make($password),
            ]
        );
    }
}

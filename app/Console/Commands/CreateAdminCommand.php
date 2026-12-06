<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminCommand extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Create the initial administrator account securely';

    public function handle(): int
    {
        $name = '';
        while ($name === '') {
            $name = trim((string) $this->ask('Administrator name'));
            if ($name === '') {
                $this->error('The administrator name is required.');
            }
        }

        $email = '';
        while (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = mb_strtolower(trim((string) $this->ask('Administrator email')));
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $this->error('Enter a valid email address.');
            } elseif (Admin::query()->where('email', $email)->exists()) {
                $this->error('An administrator already uses that email address.');
                $email = '';
            }
        }

        $username = null;
        do {
            $answer = mb_strtolower(trim((string) $this->ask('Username (optional; leave blank to skip)')));
            if ($answer === '') {
                break;
            }

            if (Admin::query()->where('username', $answer)->exists()) {
                $this->error('An administrator already uses that username.');
            } else {
                $username = $answer;
                break;
            }
        } while (true);

        do {
            $password = (string) $this->secret('Password (at least 12 characters)');
            if (mb_strlen($password) < 12) {
                $this->error('Choose a password with at least 12 characters.');

                continue;
            }

            $confirmation = (string) $this->secret('Confirm password');
            if (! hash_equals($password, $confirmation)) {
                $this->error('The passwords do not match. Please try again.');
                $password = '';
            }
        } while ($password === '');

        Admin::create([
            'name' => $name,
            'email' => $email,
            'username' => $username,
            'password' => Hash::make($password),
        ]);

        $this->info('Administrator account created successfully.');

        return self::SUCCESS;
    }
}

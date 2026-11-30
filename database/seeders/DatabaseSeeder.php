<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([1, 2] as $number) {
            $username = env("SPORT_USER_{$number}_USERNAME");
            $password = env("SPORT_USER_{$number}_PASSWORD");
            if (! is_string($username) || $username === '' || ! is_string($password) || strlen($password) < 12) {
                continue;
            }
            User::query()->firstOrCreate(['username' => $username], ['password' => Hash::make($password)]);
        }
    }
}

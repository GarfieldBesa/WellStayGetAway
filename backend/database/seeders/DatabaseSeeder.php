<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'maryannmendoza@pms.local'],
            [
                'name' => 'MaryAnnMendoza',
                'role' => 'admin',
                'password' => Hash::make('12345'),
            ]
        );
    }
}

<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'TS. Nguyễn Văn A',
            'email' => 'nva@vnkgu.edu.vn',
            'password' => Hash::make('12345678'),
        ]);

        User::create([
            'name' => 'ThS. Trần Thị B',
            'email' => 'ttb@vnkgu.edu.vn',
            'password' => Hash::make('12345678'),
        ]);
    }
}

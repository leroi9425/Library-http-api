<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1 Admin
        User::updateOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'password' => 'password123', // `password` cast in model will hash automatically
                'full_name' => 'Hệ thống Admin',
                'role' => 'admin'
            ]
        );

        // 2 Teachers
        User::updateOrCreate(
            ['email' => 'teacher1@gmail.com'],
            ['password' => 'password123', 'full_name' => 'Nguyễn Văn Thuận', 'role' => 'teacher']
        );

        User::updateOrCreate(
            ['email' => 'teacher2@gmail.com'],
            ['password' => 'password123', 'full_name' => 'Trần Thị Hòa', 'role' => 'teacher']
        );

        // 2 Students
        User::updateOrCreate(
            ['email' => 'student1@gmail.com'],
            ['password' => 'password123', 'full_name' => 'Lê Minh Tâm', 'role' => 'student']
        );

        User::updateOrCreate(
            ['email' => 'student2@gmail.com'],
            ['password' => 'password123', 'full_name' => 'Phạm Quốc Bảo', 'role' => 'student']
        );
    }
}




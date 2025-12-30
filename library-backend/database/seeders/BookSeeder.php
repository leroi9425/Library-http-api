<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Book;

class BookSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = ['Novel', 'Science', 'History', 'Technology'];
        
        for ($i = 1; $i <= 10; $i++) {
            $data = [
                'title' => "Sách mẫu số $i",
                'author' => "Tác giả $i",
                'isbn' => "ISBN-000$i",
                'category' => $categories[array_rand($categories)],
                'total_copies' => 5,
                'available_copies' => 5,
                'published_year' => 2023,
            ];

            // Use updateOrCreate so seeding is idempotent and won't throw duplicate key errors
            Book::updateOrCreate(
                ['isbn' => $data['isbn']],
                $data
            );
        }
    }
}


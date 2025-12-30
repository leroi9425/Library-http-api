<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Borrow;
use App\Models\User;
use App\Models\Book;
use Carbon\Carbon;

class BorrowSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::where('role', '!=', 'admin')->pluck('id');
        $books = Book::pluck('id');

        for ($i = 0; $i < 5; $i++) {
            $isReturned = $i > 2; // Giả lập 2 cuốn đã trả, 3 cuốn đang mượn
            
            Borrow::create([
                'user_id' => $users->random(),
                'book_id' => $books->random(),
                'borrow_date' => Carbon::now()->subDays(10),
                'due_date' => Carbon::now()->addDays(7),
                'return_date' => $isReturned ? Carbon::now() : null,
                'status' => $isReturned ? 'returned' : 'borrowed',
            ]);
        }
    }
}


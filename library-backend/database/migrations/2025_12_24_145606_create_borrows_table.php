<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
{
    Schema::create('borrows', function (Blueprint $table) {$table->id();
        
        // Khóa ngoại liên kết tới bảng users và books
        $table->foreignId('user_id')->constrained('users')->onDelete('restrict');
        $table->foreignId('book_id')->constrained('books')->onDelete('restrict');
        
        $table->date('borrow_date');
        $table->date('due_date');
        $table->date('return_date')->nullable();
        
        // Trạng thái mượn sách
        $table->enum('status', ['pending', 'borrowed', 'returned', 'overdue'])->default('borrowed');
        
        $table->text('notes')->nullable();
        $table->timestamps();

        // Thêm index cho các trường thường xuyên query theo yêu cầu
        $table->index('user_id');
        $table->index('book_id');
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('borrows');
    }
};

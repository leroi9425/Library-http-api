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
        Schema::create('users', function (Blueprint $table) {
            $table->id(); // Primary Key, Auto Increment
            $table->string('email')->unique(); // Email đăng nhập, Unique, Not Null
            $table->string('password'); // Mật khẩu đã hash, Not Null
            $table->string('full_name'); // Họ và tên đầy đủ, Not Null
            $table->string('phone_number')->nullable(); // Số điện thoại, Nullable
            $table->string('address')->nullable(); // Địa chỉ, Nullable
            
            // Vai trò: student, teacher, admin. Mặc định là student
            $table->enum('role', ['student', 'teacher', 'admin'])->default('student');
            
            $table->timestamps(); // Tạo created_at và updated_at
            
            // Thêm index cho email như yêu cầu ở Phần 1.2
            $table->index('email');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};

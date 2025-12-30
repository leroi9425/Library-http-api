<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens; // Cần thiết để dùng Token API

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Các trường có thể gán giá trị hàng loạt (Mass Assignable).
     */
    protected $fillable = [
        'email',
        'password',
        'full_name',
        'phone_number',
        'address',
        'role',
    ];

    /**
     * Các trường cần ẩn khi trả về JSON (Bảo mật).
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Tự động cast kiểu dữ liệu.
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed', // Tự động hash password từ Laravel 10
    ];

    /**
     * Quan hệ: Một user có nhiều lượt mượn sách.
     */
    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    /**
     * Helper kiểm tra vai trò admin.
     */
    public function isAdmin()
    {
        return $this->role === 'admin';
    }
}
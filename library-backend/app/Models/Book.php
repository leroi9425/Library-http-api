<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Book extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'author',
        'isbn',
        'category',
        'description',
        'total_copies',
        'available_copies',
        'published_year',
        'publisher',
    ];

    /**
     * Quan hệ: Một cuốn sách có nhiều lượt mượn
     */
    public function borrows()
    {
        return $this->hasMany(Borrow::class);
    }

    /**
     * Kiểm tra xem sách còn bản copy nào để mượn không
     */
    public function isAvailable()
    {
        return $this->available_copies > 0;
    }
}
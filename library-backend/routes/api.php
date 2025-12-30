<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BorrowController;
use App\Http\Controllers\UserController;

// --- NHÓM PUBLIC (Ai cũng vào được) ---
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// xem sach
Route::get('/books', [BookController::class, 'index']); // 4.1 Xem sách
Route::get('/books/{id}', [BookController::class, 'show']); // 4.2 Chi tiết sách


// --- NHÓM PROTECTED (Chỉ cần đăng nhập: Cả Student và Admin đều vào được) ---
Route::middleware('auth:sanctum')->group(function () {
    
    // 3.5 Lấy thông tin chính mình
    Route::get('/auth/me', [AuthController::class, 'me']); 

    // 3.2 & 3.3 Xem và Cập nhật (Logic "Admin hoặc chính chủ" đã viết trong Controller)
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);

    // 5.1 & 5.2 & 5.3 Mượn sách, Trả sách, Lịch sử của tôi
    Route::post('/borrows', [BorrowController::class, 'borrow']);
    Route::put('/borrows/{id}/return', [BorrowController::class, 'returnBook']);
    Route::get('/users/{id}/borrows', [BorrowController::class, 'userHistory']);
    Route::get('/books/{id}/borrows', [BorrowController::class, 'bookHistory']);
    Route::get('/books/search', [BookController::class, 'search']); // Route tìm kiếm nâng cao
    Route::apiResource('books', BookController::class); // Bao gồm index, store, show, update, destroy

    // borrow routes
    Route::post('/borrows', [BorrowController::class, 'borrow']);

    // --- NHÓM CHỈ ADMIN (Phải có Role Admin mới vào được) ---
    Route::middleware('role:admin')->group(function () {
        // 3.1 Lấy danh sách toàn bộ User
        Route::get('/users', [UserController::class, 'index']);
        
        // 3.4 Xóa User
        Route::delete('/users/{id}', [UserController::class, 'destroy']);
        
        // Route test vùng cấm
        Route::get('/admin-only', function () {
            return response()->json(['message' => 'Chào Admin, bạn đã vào được vùng cấm!']);
        });

        Route::post('/books', [BookController::class, 'store']);
        Route::put('/books/{id}', [BookController::class, 'update']);
        Route::delete('/books/{id}', [BookController::class, 'destroy']);
        
        Route::get('/borrows/active', [BorrowController::class, 'activeBorrows']);
    });
});
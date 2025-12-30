<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Borrow;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class BorrowController extends Controller
{
    public function borrow(Request $request)
    {
        // 1. Validate input
        $validator = Validator::make($request->all(), [
            'book_id' => 'required|exists:books,id',
            'days_to_borrow' => 'required|integer|min:1|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false, 
                'errors' => $validator->errors()
            ], 400);
        }

        $user = $request->user(); // Lấy user đang đăng nhập (đã qua middleware auth)
        $book = Book::find($request->book_id);

        // 2. Kiểm tra available_copies > 0
        if ($book->available_copies <= 0) {
            return response()->json([
                'success' => false, 
                'message' => 'Sách hiện đã hết bản copy'
            ], 400);
        }

        // 3. Kiểm tra user chưa mượn quá 5 sách cùng lúc (status != "returned")
        $activeBorrowsCount = Borrow::where('user_id', $user->id)
            ->where('status', '!=', 'returned')
            ->count();
        
        if ($activeBorrowsCount >= 5) {
            return response()->json([
                'success' => false, 
                'message' => 'Bạn không thể mượn quá 5 cuốn sách cùng lúc'
            ], 400);
        }

        // 4. Kiểm tra user chưa mượn cùng cuốn sách này (đang mượn chưa trả)
        $alreadyBorrowed = Borrow::where('user_id', $user->id)
            ->where('book_id', $book->id)
            ->where('status', '!=', 'returned')
            ->exists();

        if ($alreadyBorrowed) {
            return response()->json([
                'success' => false, 
                'message' => 'Bạn đang mượn cuốn sách này rồi'
            ], 400);
        }

        // 5. Thực hiện giao dịch (Transaction) để đảm bảo dữ liệu nhất quán
        return DB::transaction(function () use ($book, $user, $request) {
            // Tạo record trong borrows
            $borrow = Borrow::create([
                'user_id' => $user->id,
                'book_id' => $book->id,
                'borrow_date' => Carbon::now(),
                'due_date' => Carbon::now()->addDays($request->days_to_borrow),
                'status' => 'borrowed'
            ]);

            // Giảm available_copies của book đi 1
            $book->decrement('available_copies');

            return response()->json([
                'success' => true,
                'message' => 'Mượn sách thành công',
                'data' => $borrow->load('book') // Load thêm thông tin sách để trả về
            ], 201);
        });
    }

    // 5.2 Trả sách
    public function returnBook(Request $request, $id)
    {
        $user = $request->user();

        // 1. Tìm bản ghi mượn sách
        $borrow = Borrow::find($id);

        // 2. Kiểm tra tồn tại
        if (!$borrow) {
            return response()->json([
                'success' => false,
                'message' => 'Không tìm thấy thông tin mượn sách'
            ], 404);
        }

        // 3. Kiểm tra quyền sở hữu (Chỉ người mượn mới được trả)
        if ($borrow->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền trả cuốn sách này'
            ], 403);
        }

        // 4. Kiểm tra xem đã trả chưa
        if ($borrow->status === 'returned') {
            return response()->json([
                'success' => false,
                'message' => 'Sách này đã được trả trước đó rồi'
            ], 400);
        }

        // 5. Thực hiện giao dịch trả sách
        return DB::transaction(function () use ($borrow) {
            // Cập nhật bản ghi mượn
            $borrow->update([
                'return_date' => Carbon::now(),
                'status' => 'returned'
            ]);

            // Tăng số lượng sách sẵn có trong kho lên 1
            $book = Book::find($borrow->book_id);
            if ($book) {
                $book->increment('available_copies');
            }

            return response()->json([
                'success' => true,
                'message' => 'Trả sách thành công',
                'data' => $borrow
            ]);
        });
    }

        /**
     * 5.3 Lấy lịch sử mượn của User theo ID
     * Endpoint: GET /api/users/{id}/borrows
     */
    public function userHistory($id)
    {
        // 1. Kiểm tra xem user có tồn tại hay không (Tùy chọn nhưng nên có)
        // Nếu bạn đã có Model User
        $user = User::find($id);
        if (!$user) return response()->json(['message' => 'User không tồn tại'], 404);

        // 2. Lấy danh sách mượn của user đó
        $borrows = Borrow::with('book') // Load thông tin sách
            ->where('user_id', $id)
            ->orderBy('borrow_date', 'desc') // Sắp xếp ngày mượn mới nhất lên đầu
            ->get();

        return response()->json([
            'success' => true,
            'data' => $borrows
        ]);
    }

    // 5.4 Lấy lịch sử mượn của Book
    public function bookHistory(Request $request, $id)
    {
        // 1. Kiểm tra sách có tồn tại không
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Sách không tồn tại'], 404);
        }

        // 2. Khởi tạo query từ bảng Borrow
        // Sử dụng App\Models\Borrow;
        $query = Borrow::with('user') // Include thông tin user
            ->where('book_id', $id);

        // 3. Filter by status (nếu có truyền lên ?status=borrowed)
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // 4. Sắp xếp theo borrow_date giảm dần
        $query->orderBy('borrow_date', 'desc');

        // 5. Pagination (mặc định 10 bản ghi mỗi trang)
        $limit = $request->get('limit', 10);
        $history = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }

    // 5.5 Lấy danh sách sách đang mượn
    public function activeBorrows(Request $request)
    {
        $user = $request->user();
        
        // 1. Khởi tạo query lấy các bản ghi chưa trả (status != 'returned')
        $query = Borrow::with(['user', 'book'])
            ->where('status', '!=', 'returned');

        // 2. Phân quyền: Nếu KHÔNG PHẢI admin thì chỉ xem của chính mình
        // Lưu ý: Thay 'admin' bằng logic kiểm tra admin của bạn (vd: $user->is_admin)
        if ($user->role !== 'admin') { 
            $query->where('user_id', $user->id);
        }

        // 3. Filter theo status: ?status=borrowed hoặc ?status=overdue
        if ($request->filled('status')) {
            $status = $request->status;
            if ($status === 'overdue') {
                // Quá hạn = trạng thái borrowed VÀ due_date < hiện tại
                $query->where('status', 'borrowed')
                    ->where('due_date', '<', Carbon::now());
            } else {
                $query->where('status', $status);
            }
        }

        // 4. Lấy dữ liệu và xử lý Highlight (is_overdue)
        $borrows = $query->get()->map(function($borrow) {
            // Thêm một thuộc tính ảo để highlight sách quá hạn
            $borrow->is_overdue = $borrow->status === 'borrowed' && $borrow->due_date < Carbon::now();
            return $borrow;
        });

        return response()->json([
            'success' => true,
            'count' => $borrows->count(),
            'data' => $borrows
        ]);
    }

}
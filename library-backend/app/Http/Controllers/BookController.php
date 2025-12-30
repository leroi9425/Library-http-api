<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BookController extends Controller
{
    /**
     * 4.1 & 4.6 Lấy danh sách Books (Public)
     */
    public function index(Request $request)
    {
        $query = Book::query();

        // 1. Tìm kiếm (Search): ?search=keyword
        if ($request->has('search')) {
            $keyword = $request->search;
            $query->where(function($q) use ($keyword) {
                $q->where('title', 'like', "%$keyword%")
                  ->orWhere('author', 'like', "%$keyword%")
                  ->orWhere('isbn', 'like', "%$keyword%");
            });
        }

        // 2. Lọc theo thể loại: ?category=Novel
        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        // 3. Sắp xếp: ?sort=title&order=asc
        $sort = $request->get('sort', 'title');
        $order = $request->get('order', 'asc');
        $query->orderBy($sort, $order);

        // 4. Phân trang: ?limit=10
        $limit = $request->get('limit', 10);
        $books = $query->paginate($limit);

        return response()->json([
            'success' => true,
            'data' => $books
        ]);
    }

    public function show($id)
    {
        $book = Book::find($id);
        if (!$book) {
            return response()->json(['success' => false, 'message' => 'Sách không tồn tại'], 404);
        }
        return response()->json(['success' => true, 'data' => $book]);
    }

    // 4.3 Thêm sách (Chỉ Admin)
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title' => 'required|string',
            'author' => 'required|string',
            'isbn' => 'required|unique:books,isbn',
            'category' => 'required|in:Novel,Science,History,Technology',
            'total_copies' => 'required|integer|min:1'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 400);
        }

        // Khi tạo mới, available_copies = total_copies
        $data = $request->all();
        $data['available_copies'] = $request->total_copies;

        $book = Book::create($data);
        return response()->json(['success' => true, 'data' => $book], 201);
    }

    // 4.4 Cập nhật sách (Chỉ Admin)
    public function update(Request $request, $id)
    {
        print($id);
        $book = Book::find($id);
        if (!$book) return response()->json(['message' => 'Sách không tìm thấy'], 404);

        if ($request->has('total_copies')) {
            $diff = $request->total_copies - $book->total_copies;
            $new_available = $book->available_copies + $diff;
            
            if ($new_available < 0) {
                return response()->json(['message' => 'Số lượng mới không hợp lệ'], 400);
            }
            $book->available_copies = $new_available;
        }

        $book->update($request->all());
        return response()->json(['success' => true, 'data' => $book]);
    }

    // 4.5 Xóa sách (Chỉ Admin)
    public function destroy($id)
    {
        $book = Book::find($id);
        if (!$book) return response()->json(['message' => 'Sách không tìm thấy'], 404);

        // Kiểm tra xem có ai đang mượn cuốn này mà chưa trả không
        if ($book->borrows()->where('status', '!=', 'returned')->exists()) {
            return response()->json(['message' => 'Cannot delete book with active borrows'], 400);
        }

        $book->delete();
        return response()->json(['success' => true, 'message' => 'Xóa thành công']);
    }

       
    //4.6 Tìm kiếm Books nâng cao
    public function search(Request $request)
    {
        $query = Book::query();

        // 1. q: Keyword tìm kiếm (Tìm trong title, author hoặc isbn)
        if ($request->filled('q')) {
            $keyword = $request->q;
            $query->where(function($q) use ($keyword) {
                $q->where('title', 'like', "%$keyword%")
                  ->orWhere('author', 'like', "%$keyword%")
                  ->orWhere('isbn', 'like', "%$keyword%");
            });
        }

        // 2. category: Lọc chính xác theo category
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        // 3. author: Lọc theo tên tác giả (thường dùng like để linh hoạt hơn)
        if ($request->filled('author')) {
            $query->where('author', 'like', '%' . $request->author . '%');
        }

        // 4. available_only: true/false - chỉ lấy sách còn bản copy (available_copies > 0)
        if ($request->has('available_only')) {
            // Kiểm tra giá trị truyền lên là chuỗi 'true' hoặc boolean true
            $availableOnly = filter_var($request->available_only, FILTER_VALIDATE_BOOLEAN);
            if ($availableOnly) {
                $query->where('available_copies', '>', 0);
            }
        }

        $books = $query->get();

        return response()->json([
            'success' => true,
            'data' => $books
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
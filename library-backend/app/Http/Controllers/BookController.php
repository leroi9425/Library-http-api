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
}
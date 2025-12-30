<?php

namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    // HÀM INDEX PHẢI NẰM TRONG CẶP NGOẶC NHỌN CỦA CLASS
    public function index(Request $request)
    {
        $query = User::select('id', 'email', 'full_name', 'role', 'created_at');

        if ($request->search) {
            $query->where('full_name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%");
        }

        $sort = $request->get('sort', 'created_at');
        $order = $request->get('order', 'desc');
        $query->orderBy($sort, $order);

        return response()->json([
            'success' => true,
            'data' => $query->paginate($request->get('limit', 10))
        ]);
    } 
     //3.2
    public function show(Request $request, $id) {
        $user = User::find($id);
        if (!$user) {        
            return response()->json(['success' => false, 'message' => 'User không tồn tại'], 404);
        }
        
        if ($request->user()->role !== 'admin' && $request->user()->id != $id) {
            return response()->json(['success' => false, 'message' => 'Bạn không có quyền xem'], 403);
        }

        return response()->json(['success' => true, 'data' => $user]);
    }

    /**
     * 3.3 Cập nhật User (4 điểm)
     */
    public function update(Request $request, $id)
    {
        $user = User::find($id);

        // 1. Trả về 404 nếu không tìm thấy
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User không tồn tại'
            ], 404);
        }

        // 2. Quyền: Admin hoặc chính chủ mới được cập nhật
        if ($request->user()->role !== 'admin' && $request->user()->id != $id) {
            return response()->json([
                'success' => false,
                'message' => 'Bạn không có quyền cập nhật thông tin này'
            ], 403);
        }

        // 3. Validate input
        $validator = Validator::make($request->all(), [
            'full_name' => 'sometimes|required|string',
            'phone_number' => 'sometimes|nullable|string',
            'address' => 'sometimes|nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 400);
        }

        // 4. Lấy dữ liệu cơ bản (không lấy email theo yêu cầu đề bài)
        $data = $request->only(['full_name', 'phone_number', 'address']);

        // 5. Ràng buộc: Chỉ Admin mới được cập nhật role
        if ($request->user()->role === 'admin' && $request->has('role')) {
            $data['role'] = $request->role;
        }

        // 6. Thực hiện cập nhật
        $user->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Cập nhật thông tin thành công',
            'data' => $user
        ]);
    }

    public function destroy($id){
        $user = User::find($id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'User không tồn tại'], 404);
        }

        $user->delete();
        return response()->json(['success' => true, 'message' => 'Xóa User thành công']);
    }
}

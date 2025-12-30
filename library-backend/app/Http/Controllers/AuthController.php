<?php

namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash; // Đảm bảo đã import cái này ở đầu file
use App\Models\User;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        // 1. Validate đầu vào
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 400);
        }

        // 2. Kiểm tra email tồn tại
        $user = User::where('email', $request->email)->first();

        // 3. Verify password
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password'
            ], 401); // 401: Unauthorized
        }

        // 4. Tạo Token (Sanctum)
        $token = $user->createToken('auth_token')->plainTextToken;

        // 5. Trả về response thành công
        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $token,
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'full_name' => $user->full_name,
                    'role' => $user->role
                ]
            ]
        ]);
    }
    public function register(Request $request)
    {
        // 1. Validate input (Yêu cầu: email format, password min 6, role hợp lệ)
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|min:6',
            'full_name' => 'required|string',
            'phone_number' => 'nullable|string',
            'address' => 'nullable|string',
            'role' => 'nullable|in:student,teacher,admin',
        ]);

        // Trả về 400 nếu validation fail (Yêu cầu 400)
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 400);
        }

        // 2. Kiểm tra email đã tồn tại chưa (Yêu cầu 409)
        if (User::where('email', $request->email)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Email already exists'
            ], 409);
        }

        // 3. Tạo User & Hash password
        // Lưu ý: Nếu bạn dùng Model User có $casts = ['password' => 'hashed'], Laravel tự hash cho bạn.
        // Nếu không, bạn dùng: 'password' => bcrypt($request->password)
        $user = User::create([
            'email' => $request->email,
            'password' => $request->password, // Tự động hash nếu dùng Model trước đó
            'full_name' => $request->full_name,
            'phone_number' => $request->phone_number,
            'address' => $request->address,
            'role' => $request->role ?? 'student',
        ]);

        // 4. Trả về response (Yêu cầu 201 và không có password)
        return response()->json([
            'success' => true,
            'message' => 'User registered successfully',
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'full_name' => $user->full_name,
                'phone_number' => $user->phone_number,
                'address' => $user->address,
                'role' => $user->role,
                'created_at' => $user->created_at,
            ]
        ], 201);
    }

    public function me(Request $request)
    {    // Laravel tự động lấy user từ Token và gán vào $request->user()
        return response()->json([
            'success' => true,
            'data' => $request->user() // Mật khẩu đã được ẩn tự động trong Model User
        ]);
    }
}
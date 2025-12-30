<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        // 1. Kiểm tra xem người dùng đã đăng nhập chưa
        if (!$request->user()) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        // 2. Kiểm tra xem role của người dùng có nằm trong danh sách cho phép không
        if (!in_array($request->user()->role, $roles)) {
            return response()->json([
                'success' => false, 
                'message' => 'Forbidden: Bạn không có quyền truy cập chức năng này'
            ], 403); // 403: Forbidden
        }

        return $next($request);
    }
}

<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\JwtService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class AuthController
{
    // Lọc các trường thông tin công khai của người dùng.
    private function shape(User $u): array
    {
        return $u->only(['id', 'full_name', 'email', 'phone', 'role', 'created_at']);
    }

    // Tạo tài khoản khách hàng mới.
    public function register(Request $r, JwtService $jwt)
    {
        $v = Validator::make($r->all(), ['full_name' => 'required|string|max:100', 'email' => 'required|email|max:150', 'password' => 'required|string|min:6|max:72', 'phone' => 'nullable|string|max:20']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        if (User::where('email', $r->email)->exists()) return ApiResponse::error('Email already exists', 409);
        $u = User::create(['full_name' => $r->full_name, 'email' => $r->email, 'password_hash' => Hash::make($r->password), 'phone' => $r->phone, 'role' => 'CUSTOMER']);
        return ApiResponse::success(['token' => $jwt->issue($u->id, $u->role), 'token_type' => 'Bearer', 'user' => $this->shape($u)], 'Registration successful', 201);
    }

    // Xác thực thông tin và cấp token đăng nhập.
    public function login(Request $r, JwtService $jwt)
    {
        $v = Validator::make($r->all(), ['email' => 'required|email', 'password' => 'required|string']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $u = User::where('email', $r->email)->first();
        if (!$u || !Hash::check($r->password, $u->password_hash)) return ApiResponse::error('Invalid credentials', 401);
        return ApiResponse::success(['token' => $jwt->issue($u->id, $u->role), 'token_type' => 'Bearer', 'user' => $this->shape($u)], 'Login successful');
    }

    // Trả về hồ sơ của người dùng hiện tại.
    public function me(Request $r)
    {
        return ApiResponse::success($this->shape($r->user()));
    }

    // Cập nhật tên và số điện thoại hồ sơ.
    public function updateMe(Request $r)
    {
        $v = Validator::make($r->all(), ['full_name' => 'sometimes|required|string|max:100', 'phone' => 'sometimes|nullable|string|max:20']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $u = $r->user();
        $u->fill($r->only(['full_name', 'phone']))->save();
        return ApiResponse::success($this->shape($u), 'Profile updated');
    }

    // Đổi mật khẩu sau khi xác minh mật khẩu hiện tại.
    public function changePassword(Request $r)
    {
        $v = Validator::make($r->all(), ['current_password' => 'required|string', 'new_password' => 'required|string|min:6|max:72']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $u = $r->user();
        if (!Hash::check($r->current_password, $u->password_hash)) return ApiResponse::error('Current password is incorrect', 401);
        $u->password_hash = Hash::make($r->new_password);
        $u->save();
        return ApiResponse::success(null, 'Password updated');
    }
}

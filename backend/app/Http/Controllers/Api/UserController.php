<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class UserController
{
    /** Trả về các trường công khai của người dùng. */
    private function shape(User $u): array
    {
        return $u->only(['id', 'full_name', 'email', 'phone', 'role', 'created_at']);
    }

    /** Liệt kê người dùng theo bộ lọc và phân trang. */
    public function index(Request $r)
    {
        $limit = max(1, min(100, (int) $r->query('limit', 20)));
        $q = User::query();
        if ($r->filled('role')) {
            $q->where('role', $r->query('role'));
        }
        if ($r->filled('q')) {
            $q->where(fn ($x) => $x->where('full_name', 'like', '%' . $r->query('q') . '%')->orWhere('email', 'like', '%' . $r->query('q') . '%')->orWhere('phone', 'like', '%' . $r->query('q') . '%'));
        }
        $total = $q->count();
        $page = max(1, (int) $r->query('page', 1));
        return ApiResponse::success($q->orderBy('id')->skip(($page - 1) * $limit)->take($limit)->get()->map(fn ($u) => $this->shape($u))->all(), 'OK', 200, ['page' => $page, 'limit' => $limit, 'total' => $total, 'total_pages' => (int) ceil($total / $limit)]);
    }

    /** Tìm người dùng theo mã. */
    public function show(string $id)
    {
        $u = User::find($id);
        return $u ? ApiResponse::success($this->shape($u)) : ApiResponse::error('User not found', 404);
    }

    /** Cập nhật vai trò của người dùng. */
    public function role(Request $r, string $id)
    {
        $v = \Illuminate\Support\Facades\Validator::make($r->all(), ['role' => 'required|in:CUSTOMER,ADMIN']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $u = User::find($id);
        if (!$u) return ApiResponse::error('User not found', 404);
        $u->role = $r->role;
        $u->save();
        return ApiResponse::success($this->shape($u));
    }
}

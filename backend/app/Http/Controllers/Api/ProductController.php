<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ProductController
{
    // Tạo truy vấn sản phẩm kèm danh mục và biến thể.
    private function query()
    {
        return Product::with(['category:id,name,parent_id', 'variants']);
    }

    // Chuẩn hóa dữ liệu sản phẩm trả về API.
    private function shaped($p)
    {
        $a = $p->toArray();
        $a['category_name'] = $p->category?->name;
        $a['category_parent_id'] = $p->category?->parent_id;
        unset($a['category']);
        return $a;
    }

    // Liệt kê sản phẩm theo bộ lọc và phân trang.
    public function index(Request $r)
    {
        $q = $this->query();
        if ($r->filled('category_id')) $q->where(function ($filter) use ($r): void {
            $filter->where('category_id', $r->query('category_id'))->orWhereIn('category_id', function ($children) use ($r): void {
                $children->select('id')->from('categories')->where('parent_id', $r->query('category_id'));
            });
        });
        if ($r->filled('gender')) $q->where('gender', $r->query('gender'));
        if ($r->filled('q')) $q->where('name', 'like', '%'.$r->query('q').'%');
        if ($r->filled('min_price')) $q->where('price', '>=', $r->query('min_price'));
        if ($r->filled('max_price')) $q->where('price', '<=', $r->query('max_price'));
        if ($r->boolean('in_stock')) $q->whereHas('variants', fn($x) => $x->where('stock', '>', 0));
        $admin = $r->user()?->role === 'ADMIN';
        if ($admin && in_array($r->query('active'), ['0', '1'], true)) $q->where('active', (int) $r->query('active'));
        elseif (!$admin || $r->query('active') !== 'all') $q->where('active', 1);
        $sort = $r->query('sort', 'newest');
        $q->orderBy(match ($sort) {'oldest' => 'created_at', 'price_asc', 'price_desc' => 'price', 'name_asc' => 'name', default => 'created_at'}, in_array($sort, ['price_desc']) ? 'desc' : 'asc');
        if (!in_array($sort, ['oldest', 'price_asc', 'price_desc', 'name_asc'])) $q->orderBy('id', 'desc');
        $limit = max(1, min(100, (int) $r->query('limit', 12)));
        $page = max(1, (int) $r->query('page', 1));
        $total = (clone $q)->count();
        return ApiResponse::success($q->skip(($page - 1) * $limit)->take($limit)->get()->map(fn($p) => $this->shaped($p))->all(), 'OK', 200, ['page' => $page, 'limit' => $limit, 'total' => $total, 'total_pages' => (int) ceil($total / $limit)]);
    }

    // Hiển thị chi tiết sản phẩm theo mã.
    public function show(Request $r, string $id)
    {
        $p = $this->query()->find($id);
        if (!$p || (!$p->active && $r->user()?->role !== 'ADMIN')) return ApiResponse::error('Product not found', 404);
        return ApiResponse::success($this->shaped($p));
    }

    // Tạo sản phẩm cùng các biến thể được cung cấp.
    public function store(Request $r)
    {
        $v = Validator::make($r->all(), ['category_id' => 'required|exists:categories,id', 'name' => 'required|string|max:200', 'description' => 'nullable|string', 'gender' => 'sometimes|in:MEN,WOMEN,UNISEX', 'price' => 'required|integer|min:0', 'image_url' => 'nullable|string|max:500', 'active' => 'sometimes|boolean', 'variants' => 'sometimes|array', 'variants.*.size' => 'required|string|max:10', 'variants.*.color' => 'required|string|max:30', 'variants.*.stock' => 'sometimes|integer|min:0']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $p = DB::transaction(function () use ($r) {
            $p = Product::create($r->only(['category_id', 'name', 'description', 'gender', 'price', 'image_url', 'active']));
            foreach ($r->input('variants', []) as $v) $p->variants()->create($v);
            return $this->query()->find($p->id);
        });
        return ApiResponse::success($this->shaped($p), 'Product created', 201);
    }

    // Cập nhật thông tin sản phẩm theo mã.
    public function update(Request $r, string $id)
    {
        $p = Product::find($id);
        if (!$p) return ApiResponse::error('Product not found', 404);
        $v = Validator::make($r->all(), ['category_id' => 'sometimes|exists:categories,id', 'name' => 'sometimes|string|max:200', 'description' => 'sometimes|nullable|string', 'gender' => 'sometimes|in:MEN,WOMEN,UNISEX', 'price' => 'sometimes|integer|min:0', 'image_url' => 'sometimes|nullable|string|max:500', 'active' => 'sometimes|boolean']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $p->fill($r->only(['category_id', 'name', 'description', 'gender', 'price', 'image_url', 'active']))->save();
        return ApiResponse::success($this->shaped($this->query()->find($id)), 'Product updated');
    }

    // Xóa mềm hoặc xóa hẳn sản phẩm theo yêu cầu.
    public function destroy(Request $r, string $id)
    {
        $p = Product::find($id);
        if (!$p) return ApiResponse::error('Product not found', 404);
        if ($r->boolean('hard')) {
            if (OrderItem::whereIn('variant_id', ProductVariant::where('product_id', $id)->select('id'))->exists()) return ApiResponse::error('Product has order items', 409);
            DB::transaction(function () use ($p) {
                $p->variants()->delete();
                $p->delete();
            });
        } else {
            $p->active = 0;
            $p->save();
        }
        return ApiResponse::success(null, 'Product deleted');
    }
}

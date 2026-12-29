<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CategoryController
{
    // Liệt kê danh mục cùng số lượng sản phẩm.
    public function index()
    {
        return ApiResponse::success(Category::query()->select('categories.id', 'categories.name')->selectRaw('COUNT(CASE WHEN products.active = 1 THEN 1 END) as active_product_count')->selectRaw('COUNT(products.id) as total_product_count')->leftJoin('products', 'products.category_id', '=', 'categories.id')->groupBy('categories.id', 'categories.name')->orderBy('categories.id')->get());
    }

    // Tìm danh mục theo mã định danh.
    public function show(string $id)
    {
        $c = Category::find($id);
        return $c ? ApiResponse::success($c->only(['id', 'name'])) : ApiResponse::error('Category not found', 404);
    }

    // Tạo danh mục mới sau khi kiểm tra dữ liệu.
    public function store(Request $r)
    {
        $v = Validator::make($r->all(), ['name' => 'required|string|max:100']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        if (Category::where('name', $r->name)->exists()) return ApiResponse::error('Category name already exists', 409);
        $c = Category::create(['name' => $r->name]);
        return ApiResponse::success($c->only(['id', 'name']), 'Category created', 201);
    }

    // Cập nhật tên danh mục hiện có.
    public function update(Request $r, string $id)
    {
        $v = Validator::make($r->all(), ['name' => 'required|string|max:100']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $c = Category::find($id);
        if (!$c) return ApiResponse::error('Category not found', 404);
        if (Category::where('name', $r->name)->where('id', '!=', $id)->exists()) return ApiResponse::error('Category name already exists', 409);
        $c->name = $r->name;
        $c->save();
        return ApiResponse::success($c->only(['id', 'name']), 'Category updated');
    }

    // Xóa danh mục khi không còn sản phẩm liên kết.
    public function destroy(string $id)
    {
        $c = Category::find($id);
        if (!$c) return ApiResponse::error('Category not found', 404);
        if (Product::where('category_id', $id)->exists()) return ApiResponse::error('Category contains products', 409);
        $c->delete();
        return ApiResponse::success(null, 'Category deleted');
    }
}

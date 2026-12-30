<?php
declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\Category;
use App\Models\Product;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CategoryController
{
    // Liệt kê danh mục và số sản phẩm trực tiếp hoặc thuộc danh mục con.
    public function index()
    {
        $rows = Category::query()->select('categories.id', 'categories.name', 'categories.parent_id')
            ->selectRaw('COUNT(DISTINCT CASE WHEN products.active = 1 THEN products.id END) AS active_product_count')
            ->selectRaw('COUNT(DISTINCT products.id) AS total_product_count')
            ->leftJoin('products', function ($join): void {
                $join->on('products.category_id', '=', 'categories.id')
                    ->orWhereIn('products.category_id', function ($query): void {
                        $query->select('children.id')->from('categories AS children')->whereColumn('children.parent_id', 'categories.id');
                    });
            })->groupBy('categories.id', 'categories.name', 'categories.parent_id')->orderBy('categories.id')->get();
        return ApiResponse::success($rows->all());
    }

    // Trả thông tin danh mục theo mã.
    public function show(string $id)
    {
        $c = Category::find($id);
        return $c ? ApiResponse::success($c->only(['id', 'name', 'parent_id'])) : ApiResponse::error('Category not found', 404);
    }

    // Tạo danh mục gốc hoặc danh mục con của danh mục gốc.
    public function store(Request $r)
    {
        $v = Validator::make($r->all(), ['name' => 'required|string|max:100', 'parent_id' => 'sometimes|nullable|integer|exists:categories,id']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        if (Category::where('name', $r->name)->exists()) return ApiResponse::error('Category name already exists', 409);
        if ($r->filled('parent_id') && Category::whereKey($r->input('parent_id'))->whereNotNull('parent_id')->exists()) return ApiResponse::error('Parent category must be a root category', 422);
        $c = Category::create(['name' => $r->name, 'parent_id' => $r->input('parent_id')]);
        return ApiResponse::success($c->only(['id', 'name', 'parent_id']), 'Category created', 201);
    }

    // Cập nhật danh mục và giữ cấu trúc tối đa hai cấp.
    public function update(Request $r, string $id)
    {
        $v = Validator::make($r->all(), ['name' => 'required|string|max:100', 'parent_id' => 'sometimes|nullable|integer|exists:categories,id']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $c = Category::find($id);
        if (!$c) return ApiResponse::error('Category not found', 404);
        if (Category::where('name', $r->name)->where('id', '!=', $id)->exists()) return ApiResponse::error('Category name already exists', 409);
        if ($r->exists('parent_id') && $r->input('parent_id') !== null) {
            $parentId = (int) $r->input('parent_id');
            if ($parentId === (int) $id || Category::whereKey($parentId)->whereNotNull('parent_id')->exists() || Category::where('parent_id', $id)->exists()) return ApiResponse::error('Invalid parent category', 422);
        }
        $c->name = $r->name;
        if ($r->exists('parent_id')) $c->parent_id = $r->input('parent_id');
        $c->save();
        return ApiResponse::success($c->only(['id', 'name', 'parent_id']), 'Category updated');
    }

    // Chặn xóa danh mục còn sản phẩm hoặc danh mục con.
    public function destroy(string $id)
    {
        $c = Category::find($id);
        if (!$c) return ApiResponse::error('Category not found', 404);
        if (Product::where('category_id', $id)->exists() || Category::where('parent_id', $id)->exists()) return ApiResponse::error('Category contains products or child categories', 409);
        $c->delete();
        return ApiResponse::success(null, 'Category deleted');
    }
}

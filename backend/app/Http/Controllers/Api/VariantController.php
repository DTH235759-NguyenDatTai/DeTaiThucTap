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

class VariantController
{
    /** Liệt kê biến thể thuộc sản phẩm. */
    public function index(Request $r, string $productId)
    {
        if (!Product::find($productId)) return ApiResponse::error('Product not found', 404);
        return ApiResponse::success(ProductVariant::where('product_id', $productId)->orderBy('id')->get());
    }

    /** Tạo biến thể mới cho sản phẩm. */
    public function store(Request $r, string $productId)
    {
        if (!Product::find($productId)) return ApiResponse::error('Product not found', 404);
        $v = Validator::make($r->all(), ['size' => 'required|string|max:10', 'color' => 'required|string|max:30', 'stock' => 'sometimes|integer|min:0']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $d = $r->only(['size', 'color', 'stock']);
        $d['product_id'] = $productId;
        if (ProductVariant::where($d)->exists()) return ApiResponse::error('Variant already exists', 409);
        return ApiResponse::success(ProductVariant::create($d), 'Variant created', 201);
    }

    /** Cập nhật thông tin biến thể. */
    public function update(Request $r, string $id)
    {
        $v = Validator::make($r->all(), ['size' => 'sometimes|required|string|max:10', 'color' => 'sometimes|required|string|max:30', 'stock' => 'sometimes|required|integer|min:0']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $x = ProductVariant::find($id);
        if (!$x) return ApiResponse::error('Variant not found', 404);
        $x->fill($r->only(['size', 'color', 'stock']))->save();
        return ApiResponse::success($x);
    }

    /** Điều chỉnh tồn kho của biến thể. */
    public function stock(Request $r, string $id)
    {
        $v = Validator::make($r->all(), ['stock' => 'sometimes|required|integer|min:0', 'delta' => 'sometimes|required|integer']);
        if ($v->fails() || (!$r->exists('stock') && !$r->exists('delta')) || ($r->exists('stock') && $r->exists('delta'))) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $x = DB::transaction(function () use ($r, $id) {
            $x = ProductVariant::whereKey($id)->lockForUpdate()->first();
            if (!$x) return null;
            $next = $r->exists('stock') ? (int) $r->input('stock') : $x->stock + (int) $r->input('delta');
            if ($next < 0) return false;
            $x->stock = $next;
            $x->save();
            return $x;
        });
        if ($x === null) return ApiResponse::error('Variant not found', 404);
        if ($x === false) return ApiResponse::error('Stock cannot be negative', 422);
        return ApiResponse::success($x);
    }

    /** Xóa biến thể chưa được dùng trong đơn hàng. */
    public function destroy(string $id)
    {
        $x = ProductVariant::find($id);
        if (!$x) return ApiResponse::error('Variant not found', 404);
        if (OrderItem::where('variant_id', $id)->exists()) return ApiResponse::error('Variant has order items', 409);
        $x->delete();
        return ApiResponse::success(null, 'Variant deleted');
    }
}

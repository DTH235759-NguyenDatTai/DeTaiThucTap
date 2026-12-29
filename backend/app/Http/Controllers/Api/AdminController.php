<?php
declare(strict_types=1);
namespace App\Http\Controllers\Api;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\ApiResponse;

class AdminController
{
    // Tổng hợp số liệu quản trị cửa hàng.
    public function stats()
    {
        return ApiResponse::success([
            'total_users' => User::count(),
            'total_categories' => Category::count(),
            'active_products' => Product::where('active', 1)->count(),
            'total_orders' => Order::count(),
            'completed_revenue' => \App\Models\OrderItem::whereHas('order', fn ($q) => $q->where('status', 'COMPLETED'))->selectRaw('COALESCE(SUM(quantity * unit_price),0) as total')->value('total'),
            'orders_by_status' => Order::selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status'),
            'low_stock_variants' => ProductVariant::with('product:id,name')->where('stock', '<=', 5)->orderBy('stock')->limit(20)->get(),
        ]);
    }
}

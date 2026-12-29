<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Models\{Order, OrderItem, ProductVariant};
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Validator};

class OrderController
{
    // Chuẩn hóa đơn hàng và tính tổng tiền từ các mặt hàng.
    private function shaped($o)
    {
        $o->loadMissing('items.variant.product');
        $a = $o->toArray();
        $a['total_amount'] = (int) $o->items->sum(fn($i) => $i->quantity * $i->unit_price);
        return $a;
    }

    // Tạo đơn hàng và trừ tồn kho các biến thể.
    public function store(Request $r)
    {
        $v = Validator::make($r->all(), ['receiver_name' => 'required|string|max:100', 'receiver_phone' => 'required|string|max:20', 'shipping_address' => 'required|string|max:500', 'items' => 'required|array|min:1', 'items.*.variant_id' => 'required|integer', 'items.*.quantity' => 'required|integer|min:1']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $items = $r->input('items');
        $qty = [];
        foreach ($items as $i) $qty[$i['variant_id']] = ($qty[$i['variant_id']] ?? 0) + (int) $i['quantity'];
        ksort($qty);
        $o = DB::transaction(function () use ($r, $qty) {
            $vs = ProductVariant::whereIn('id', array_keys($qty))->orderBy('id')->lockForUpdate()->with('product')->get()->keyBy('id');
            if ($vs->count() !== count($qty)) return null;
            foreach ($qty as $id => $n) if (!$vs[$id]->product?->active || $vs[$id]->stock < $n) return false;
            $o = Order::create(['user_id' => $r->user()->id, 'status' => 'PENDING', 'receiver_name' => $r->input('receiver_name'), 'receiver_phone' => $r->input('receiver_phone'), 'shipping_address' => $r->input('shipping_address'), 'created_at' => now()]);
            foreach ($qty as $id => $n) {
                $x = $vs[$id];
                $x->decrement('stock', $n);
                $o->items()->create(['variant_id' => $id, 'quantity' => $n, 'unit_price' => $x->product->price]);
            }
            return $o->load('items');
        });
        if (!$o) return ApiResponse::error('Variant unavailable or insufficient stock', 409);
        return ApiResponse::success($this->shaped($o), 'Order created', 201);
    }

    // Liệt kê đơn hàng theo quyền và bộ lọc yêu cầu.
    public function index(Request $r)
    {
        $q = Order::with('items');
        if ($r->user()->role !== 'ADMIN') $q->where('user_id', $r->user()->id);
        else {
            foreach (['status', 'user_id'] as $f) if ($r->filled($f)) $q->where($f, $r->query($f));
            if ($r->filled('q')) $q->where(fn($x) => $x->where('receiver_name', 'like', '%' . $r->query('q') . '%')->orWhere('receiver_phone', 'like', '%' . $r->query('q') . '%'));
        }
        $page = max(1, (int) $r->query('page', 1));
        $limit = max(1, min(100, (int) $r->query('limit', 20)));
        $total = (clone $q)->count();
        $data = $q->orderByDesc('id')->skip(($page - 1) * $limit)->take($limit)->get()->map(fn($o) => $this->shaped($o));
        return ApiResponse::success($data, 'OK', 200, ['page' => $page, 'limit' => $limit, 'total' => $total, 'total_pages' => (int) ceil($total / $limit)]);
    }

    // Lấy chi tiết đơn hàng nếu người dùng có quyền xem.
    public function show(Request $r, string $id)
    {
        $o = Order::with('items')->find($id);
        if (!$o) return ApiResponse::error('Order not found', 404);
        if ($r->user()->role !== 'ADMIN' && $o->user_id !== $r->user()->id) return ApiResponse::error('Forbidden', 403);
        return ApiResponse::success($this->shaped($o));
    }

    // Kiểm tra chuyển trạng thái và hoàn kho khi cần.
    public function status(Request $r, string $id)
    {
        $v = Validator::make($r->all(), ['status' => 'required|in:PENDING,CONFIRMED,SHIPPING,COMPLETED,CANCELLED,DELIVERY_FAILED,RETURN_REQUESTED,RETURNED']);
        if ($v->fails()) return ApiResponse::error('Validation failed', 422, $v->errors()->toArray());
        $map = ['PENDING' => ['CONFIRMED', 'CANCELLED'], 'CONFIRMED' => ['SHIPPING', 'CANCELLED'], 'SHIPPING' => ['COMPLETED', 'DELIVERY_FAILED'], 'DELIVERY_FAILED' => ['SHIPPING', 'CANCELLED'], 'RETURN_REQUESTED' => ['RETURNED', 'COMPLETED']];
        $o = DB::transaction(function () use ($r, $id, $map) {
            $o = Order::whereKey($id)->lockForUpdate()->first();
            if (!$o) return null;
            $admin = $r->user()->role === 'ADMIN';
            if (!$admin && $o->user_id !== $r->user()->id) return 'forbidden';
            $to = $r->input('status');
            $allowed = $admin ? ($map[$o->status] ?? []) : (['PENDING' => ['CANCELLED'], 'COMPLETED' => ['RETURN_REQUESTED']][$o->status] ?? []);
            if (!in_array($to, $allowed, true)) return false;
            $o->status = $to;
            $o->save();
            if (in_array($to, ['CANCELLED', 'RETURNED'])) {
                $its = OrderItem::where('order_id', $o->id)->orderBy('variant_id')->get();
                $vs = ProductVariant::whereIn('id', $its->pluck('variant_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
                foreach ($its as $i) if (isset($vs[$i->variant_id])) $vs[$i->variant_id]->increment('stock', $i->quantity);
            }
            return $o->load('items');
        });
        if ($o === null) return ApiResponse::error('Order not found', 404);
        if ($o === 'forbidden') return ApiResponse::error('Forbidden', 403);
        if ($o === false) return ApiResponse::error('Invalid status transition', 422);
        return ApiResponse::success($this->shaped($o));
    }

    // Hủy đơn bằng cách chuyển trạng thái sang CANCELLED.
    public function cancel(Request $r, string $id)
    {
        $r->merge(['status' => 'CANCELLED']);
        return $this->status($r, $id);
    }

    // Gửi yêu cầu trả hàng cho đơn hàng.
    public function returnRequest(Request $r, string $id)
    {
        $r->merge(['status' => 'RETURN_REQUESTED']);
        return $this->status($r, $id);
    }
}

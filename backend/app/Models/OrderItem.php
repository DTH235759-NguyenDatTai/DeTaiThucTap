<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class OrderItem extends Model
{
    protected $table = 'order_items';
    public $timestamps = false;
    protected $fillable = ['order_id', 'variant_id', 'quantity', 'unit_price'];
    protected $casts = ['unit_price' => 'integer'];

    // Lấy đơn hàng chứa mục hàng này.
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    // Lấy biến thể sản phẩm của mục hàng.
    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}

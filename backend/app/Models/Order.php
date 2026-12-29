<?php
declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'orders';
    public $timestamps = false;
    protected $fillable = ['user_id','status','receiver_name','receiver_phone','shipping_address','created_at'];
    protected $casts = ['created_at' => 'datetime'];

    /** Lấy người dùng đã đặt đơn hàng. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Lấy các sản phẩm trong đơn hàng. */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}

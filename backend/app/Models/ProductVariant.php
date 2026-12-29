<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ProductVariant extends Model
{
    protected $table = 'product_variants';
    public $timestamps = false;
    protected $fillable = ['product_id', 'size', 'color', 'stock'];

    // Lấy sản phẩm chứa biến thể này.
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}

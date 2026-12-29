<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Product extends Model
{
    protected $table = 'products';
    public $timestamps = false;
    protected $fillable = ['category_id', 'name', 'description', 'gender', 'price', 'image_url', 'active', 'created_at'];
    protected $casts = ['active' => 'boolean', 'price' => 'integer', 'created_at' => 'datetime'];

    // Lấy danh mục của sản phẩm.
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    // Lấy các biến thể thuộc sản phẩm.
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }
}

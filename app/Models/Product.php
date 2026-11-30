<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'category_id',
        'unit_id',
        'sku',
        'name',
        'purchase_price',
        'selling_price',
        'quantity',
        'min_stock',
        'is_active',
        'description',
        'notes',
        'image',
    ];

    protected $appends = [
        'image_url',
        'stock_status',
        'effective_min_stock',
    ];

    protected $casts = [
        'purchase_price' => 'float',
        'selling_price' => 'float',
        'quantity' => 'integer',
        'min_stock' => 'integer',
        'is_active' => 'boolean',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function unit()
    {
        return $this->belongsTo(Unit::class);
    }

    public function purchaseItems()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class)->latest();
    }

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class)->latest();
    }

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image) {
            return null;
        }

        if (str_starts_with($this->image, 'http://') || str_starts_with($this->image, 'https://')) {
            return $this->image;
        }

        if (\Illuminate\Support\Facades\Storage::disk('public')->exists($this->image)) {
            return asset('storage/' . $this->image);
        }

        return null;
    }

    /**
     * Effective low-stock threshold: product override if set, otherwise category default.
     */
    public function getEffectiveMinStockAttribute(): int
    {
        if ($this->min_stock !== null) {
            return (int) $this->min_stock;
        }

        return (int) ($this->category?->min_stock ?? 0);
    }

    public function getStockStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }
        if ($this->quantity <= 0) {
            return 'out_of_stock';
        }
        if ($this->quantity <= $this->effective_min_stock) {
            return 'low_stock';
        }
        return 'in_stock';
    }

    /**
     * SQL expression for effective low-stock threshold (product override or category default).
     */
    public static function effectiveMinStockSql(): string
    {
        return 'COALESCE(products.min_stock, (SELECT categories.min_stock FROM categories WHERE categories.id = products.category_id), 0)';
    }

    /**
     * Scope to products at or below their effective low-stock threshold.
     */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->whereRaw('products.quantity <= ' . self::effectiveMinStockSql());
    }

    /**
     * Scope to products strictly above their effective low-stock threshold.
     */
    public function scopeInStock(Builder $query): Builder
    {
        return $query->whereRaw('products.quantity > ' . self::effectiveMinStockSql());
    }

    /**
     * Scope to attach recent completed sales volume & frequency for prioritizing fast-moving items.
     */
    public function scopeWithSalesFrequency(Builder $query, int $days = 30): Builder
    {
        if (empty($query->getQuery()->columns)) {
            $query->select('products.*');
        }

        $since = now()->subDays($days)->toDateTimeString();

        $soldQtySql = "COALESCE((
            SELECT SUM(sale_items.quantity)
            FROM sale_items
            INNER JOIN sales ON sales.id = sale_items.sale_id
            WHERE sale_items.product_id = products.id
              AND sales.status = 'completed'
              AND sales.sale_date >= ?
        ), 0)";

        $salesCountSql = "COALESCE((
            SELECT COUNT(DISTINCT sale_items.sale_id)
            FROM sale_items
            INNER JOIN sales ON sales.id = sale_items.sale_id
            WHERE sale_items.product_id = products.id
              AND sales.status = 'completed'
              AND sales.sale_date >= ?
        ), 0)";

        return $query
            ->selectRaw("{$soldQtySql} as recent_sold_qty", [$since])
            ->selectRaw("{$salesCountSql} as recent_sales_count", [$since]);
    }
}

<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    public function scopeVisible($query)
    {
        return $query->where('status', 'Active');
    }

    public function colors()
    {
        return $this->belongsToMany(Color::class)->withTimestamps();
    }

    public function activeColors()
    {
        return $this->colors()->where('colors.status', 'Active')->orderBy('colors.colorName');
    }

    public function orderedColors()
    {
        return $this->colors()
            ->orderByRaw("CASE WHEN colors.status = 'Active' THEN 0 ELSE 1 END")
            ->orderBy('colors.colorName');
    }

    public function sizes()
    {
        return $this->belongsToMany(Size::class)->withPivot('stock')->withTimestamps()->ordered();
    }

    public function activeSizes()
    {
        return $this->sizes()->where('sizes.status', 'Active');
    }

    public function options()
    {
        return $this->belongsToMany(Option::class, 'option_product')
            ->withPivot('price')
            ->withTimestamps();
    }

    public function purchase()
    {
        return $this->hasMany(Purchase::class);
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class)->withTimestamps();
    }

    public function media()
    {
        return $this->belongsToMany(Media::class)->withTimestamps();
    }

    public function order()
    {
        return $this->belongsToMany(Order::class)->withTimestamps();
    }

    public function stockRecord()
    {
        return $this->hasOne(Stock::class, 'product_id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function availableStock()
    {
        return max(0, (int) optional($this->stockRecord)->stock);
    }

    public function sizeIdForName($sizeName)
    {
        if (!$sizeName) {
            return null;
        }

        $this->loadMissing('sizes');
        $size = $this->sizes->firstWhere('sizeName', $sizeName);

        return $size ? (int) $size->id : null;
    }

    public function colorIdForName($colorName)
    {
        if (!$colorName) {
            return null;
        }

        $this->loadMissing('colors');
        $color = $this->colors->firstWhere('colorName', $colorName);

        return $color ? (int) $color->id : null;
    }

    public function variantFor($colorId, $sizeId = null)
    {
        if (!$colorId) {
            return null;
        }

        $this->loadMissing('variants');
        $key = 'color:' . (int) $colorId . ':size:' . ($sizeId ? (int) $sizeId : 'none');

        return $this->variants->firstWhere('variant_key', $key);
    }

    public function inventoryBucket($colorId = null, $sizeId = null)
    {
        $this->loadMissing('stockRecord', 'sizes', 'colors', 'variants');

        $variant = $colorId ? $this->variantFor($colorId, $sizeId) : null;
        if ($variant && $variant->stock !== null) {
            return [
                'key' => 'variant:' . $variant->id,
                'type' => 'variant',
                'stock' => max(0, (int) $variant->stock),
                'variant_id' => (int) $variant->id,
                'size_id' => $sizeId ? (int) $sizeId : null,
                'uses_size_stock' => false,
            ];
        }

        $size = $sizeId ? $this->sizes->firstWhere('id', (int) $sizeId) : null;
        if ($size && $size->pivot->stock !== null) {
            return [
                'key' => 'size:' . $this->id . ':' . $size->id,
                'type' => 'size',
                'stock' => max(0, (int) $size->pivot->stock),
                'variant_id' => null,
                'size_id' => (int) $size->id,
                'uses_size_stock' => true,
            ];
        }

        return [
            'key' => 'product:' . $this->id,
            'type' => 'product',
            'stock' => $this->availableStock(),
            'variant_id' => null,
            'size_id' => $size ? (int) $size->id : null,
            'uses_size_stock' => false,
        ];
    }

    public function inventorySelectionForNames($colorName = null, $sizeName = null)
    {
        $this->loadMissing('colors', 'sizes');
        $color = $colorName ? $this->colors->firstWhere('colorName', $colorName) : null;
        $size = $sizeName ? $this->sizes->firstWhere('sizeName', $sizeName) : null;
        $bucket = $this->inventoryBucket($color ? $color->id : null, $size ? $size->id : null);

        return array_merge($bucket, [
            'color_id' => $color ? (int) $color->id : null,
            'size_id' => $size ? (int) $size->id : null,
        ]);
    }

    public function availableStockForSize($sizeId = null)
    {
        if ($sizeId) {
            $this->loadMissing('sizes');
            $size = $this->sizes->firstWhere('id', (int) $sizeId);
            if ($size && $size->pivot->stock !== null) {
                return max(0, (int) $size->pivot->stock);
            }
        }

        return $this->availableStock();
    }

    public function isSoldOutForSize($sizeId = null)
    {
        return (int) $this->isStockOut === 1 || $this->availableStockForSize($sizeId) <= 0;
    }

    public function availableStockForVariant($colorId = null, $sizeId = null)
    {
        return max(0, (int) $this->inventoryBucket($colorId, $sizeId)['stock']);
    }

    public function isSoldOutForVariant($colorId = null, $sizeId = null)
    {
        $this->loadMissing('colors', 'sizes');

        if ($colorId) {
            $color = $this->colors->firstWhere('id', (int) $colorId);
            if (!$color || $color->status !== 'Active') {
                return true;
            }
        }

        if ($sizeId) {
            $size = $this->sizes->firstWhere('id', (int) $sizeId);
            if (!$size || $size->status !== 'Active') {
                return true;
            }
        }

        return (int) $this->isStockOut === 1 || $this->availableStockForVariant($colorId, $sizeId) <= 0;
    }

    public function availableStockTotal()
    {
        $this->loadMissing('colors', 'sizes', 'variants', 'stockRecord');

        $sizes = $this->sizes;
        $colors = $this->colors;
        if ($colors->isEmpty()) {
            if ($sizes->isEmpty()) {
                return $this->availableStock();
            }

            $activeSizes = $sizes->where('status', 'Active');
            if ($activeSizes->isEmpty()) {
                return 0;
            }

            $sizeStock = (int) $activeSizes->filter(function ($size) {
                return $size->pivot->stock !== null;
            })->sum(function ($size) {
                return (int) $size->pivot->stock;
            });
            $hasSharedStock = $activeSizes->contains(function ($size) {
                return $size->pivot->stock === null;
            });

            return $sizeStock + ($hasSharedStock ? $this->availableStock() : 0);
        }

        $activeColors = $colors->where('status', 'Active');
        if ($activeColors->isEmpty()) {
            return 0;
        }

        $hasAssignedSizes = $sizes->isNotEmpty();
        $activeSizes = $sizes->where('status', 'Active');
        if ($hasAssignedSizes && $activeSizes->isEmpty()) {
            return 0;
        }

        $total = 0;
        $fallbackSizes = [];
        $needsSharedStock = false;
        $sizeOptions = $hasAssignedSizes ? $activeSizes : collect([null]);

        foreach ($activeColors as $color) {
            foreach ($sizeOptions as $size) {
                $variant = $this->variantFor($color->id, $size ? $size->id : null);
                if ($variant && $variant->stock !== null) {
                    $total += max(0, (int) $variant->stock);
                    continue;
                }

                if ($size && $size->pivot->stock !== null) {
                    $fallbackSizes[$size->id] = max(0, (int) $size->pivot->stock);
                } else {
                    $needsSharedStock = true;
                }
            }
        }

        return $total + array_sum($fallbackSizes) + ($needsSharedStock ? $this->availableStock() : 0);
    }

    public function isSoldOut()
    {
        return (int) $this->isStockOut === 1 || $this->availableStockTotal() <= 0;
    }

    public function salePercentage()
    {
        $regular = (float) $this->productRegularPrice;
        $sale = (float) $this->productSalePrice;
        return $regular > 0 && $sale > 0 && $sale < $regular
            ? (int) round((($regular - $sale) / $regular) * 100)
            : 0;
    }

    public function url()
    {
        return url('product/' . $this->ProductSlug . '/' . $this->id);
    }

    public function price()
    {
        return $this->productSalePrice > 0 ? $this->productSalePrice : $this->productRegularPrice;
    }

    public function htmlPrice()
    {
        $sale = (float) $this->productSalePrice;
        $regular = (float) $this->productRegularPrice;
        if ($sale > 0 && $regular > 0 && $sale < $regular) {
            return '<span class="leatherket-price-line"><span class="product-price">৳ '
                . number_format($sale, 2) . '</span><del class="product-price-old">৳ '
                . number_format($regular, 2) . '</del></span>';
        }
        $price = $sale > 0 ? $sale : $regular;
        return '<span class="leatherket-price-line"><span class="product-price">৳ '
            . number_format($price, 2) . '</span></span>';
    }
}

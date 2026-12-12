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
        return $this->belongsToMany(Color::class, 'color_product')
            ->withPivot('sort_order')
            ->withTimestamps()
            ->orderByRaw('CASE WHEN color_product.sort_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('color_product.sort_order')
            ->orderBy('color_product.id');
    }

    public function activeColors()
    {
        return $this->colors()->where('colors.status', 'Active');
    }

    public function orderedColors()
    {
        return $this->colors();
    }

    public function sizes()
    {
        return $this->belongsToMany(Size::class, 'product_size')
            ->withPivot('stock', 'sort_order')
            ->withTimestamps()
            ->orderByRaw('CASE WHEN product_size.sort_order IS NULL THEN 1 ELSE 0 END')
            ->orderBy('product_size.sort_order')
            ->orderBy('product_size.id');
    }

    public function activeSizes()
    {
        return $this->sizes()->where('sizes.status', 'Active');
    }

    public function syncAttributesAndVariants(array $rawColorIds = [], array $rawSizeIds = []): void
    {
        $orderedColorIds = $this->normalizeOrderedIds($rawColorIds);
        if (!empty($orderedColorIds)) {
            $validColorIds = array_flip(Color::whereIn('id', $orderedColorIds)->pluck('id')->all());
            $orderedColorIds = array_values(array_filter($orderedColorIds, function ($id) use ($validColorIds) {
                return isset($validColorIds[$id]);
            }));
        }

        $colorSync = [];
        foreach ($orderedColorIds as $index => $colorId) {
            $colorSync[$colorId] = ['sort_order' => $index + 1];
        }
        $this->colors()->sync($colorSync);

        $orderedSizeIds = $this->normalizeOrderedIds($rawSizeIds);
        if (!empty($orderedSizeIds)) {
            $validSizeIds = array_flip(Size::whereIn('id', $orderedSizeIds)->pluck('id')->all());
            $orderedSizeIds = array_values(array_filter($orderedSizeIds, function ($id) use ($validSizeIds) {
                return isset($validSizeIds[$id]);
            }));
        }

        $sizeSync = [];
        foreach ($orderedSizeIds as $index => $sizeId) {
            $sizeSync[$sizeId] = ['sort_order' => $index + 1];
        }
        $this->sizes()->sync($sizeSync);

        $this->unsetRelation('colors');
        $this->unsetRelation('sizes');
        ProductVariant::syncForProduct($this);
    }

    private function normalizeOrderedIds(array $rawIds): array
    {
        $ordered = [];
        foreach ($rawIds as $rawId) {
            if (!is_numeric($rawId)) {
                continue;
            }
            $id = (int) $rawId;
            if ($id > 0 && !in_array($id, $ordered, true)) {
                $ordered[] = $id;
            }
        }

        return $ordered;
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

    public function usesSharedStock(): bool
    {
        return $this->stockBreakdown()['uses_shared_stock'];
    }

    public function availableStockTotal()
    {
        return $this->stockBreakdown()['total'];
    }

    private function stockBreakdown(): array
    {
        $this->loadMissing('colors', 'sizes', 'variants', 'stockRecord');

        $sizes = $this->sizes;
        $colors = $this->colors;
        if ($colors->isEmpty()) {
            if ($sizes->isEmpty()) {
                return [
                    'total' => $this->availableStock(),
                    'uses_shared_stock' => true,
                ];
            }

            $activeSizes = $sizes->where('status', 'Active');
            if ($activeSizes->isEmpty()) {
                return [
                    'total' => 0,
                    'uses_shared_stock' => false,
                ];
            }

            $sizeStock = (int) $activeSizes->filter(function ($size) {
                return $size->pivot->stock !== null;
            })->sum(function ($size) {
                return max(0, (int) $size->pivot->stock);
            });
            $hasSharedStock = $activeSizes->contains(function ($size) {
                return $size->pivot->stock === null;
            });

            return [
                'total' => $sizeStock + ($hasSharedStock ? $this->availableStock() : 0),
                'uses_shared_stock' => $hasSharedStock,
            ];
        }

        $activeColors = $colors->where('status', 'Active');
        if ($activeColors->isEmpty()) {
            return [
                'total' => 0,
                'uses_shared_stock' => false,
            ];
        }

        $hasAssignedSizes = $sizes->isNotEmpty();
        $activeSizes = $sizes->where('status', 'Active');
        if ($hasAssignedSizes && $activeSizes->isEmpty()) {
            return [
                'total' => 0,
                'uses_shared_stock' => false,
            ];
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

        return [
            'total' => $total + array_sum($fallbackSizes) + ($needsSharedStock ? $this->availableStock() : 0),
            'uses_shared_stock' => $needsSharedStock,
        ];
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

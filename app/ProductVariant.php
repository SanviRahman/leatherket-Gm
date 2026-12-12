<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class ProductVariant extends Model
{
    use SoftDeletes;

    protected $table = 'product_variants';

    protected $fillable = [
        'product_id', 'color_id', 'size_id', 'variant_key', 'stock',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function color()
    {
        return $this->belongsTo(Color::class);
    }

    public function size()
    {
        return $this->belongsTo(Size::class);
    }

    public function label()
    {
        $parts = [];
        if ($this->color) {
            $parts[] = $this->color->colorName;
        }
        if ($this->size) {
            $parts[] = $this->size->sizeName;
        }
        return implode(' / ', $parts);
    }

    public static function syncForProduct(Product $product)
    {
        $product->load(['colors', 'sizes']);
        $expectedKeys = [];

        foreach ($product->colors as $color) {
            if ($product->sizes->isEmpty()) {
                $key = 'color:' . (int) $color->id . ':size:none';
                $expectedKeys[] = $key;
                self::restoreOrCreateVariant($product->id, (int) $color->id, null, $key);
                continue;
            }

            foreach ($product->sizes as $size) {
                $key = 'color:' . (int) $color->id . ':size:' . (int) $size->id;
                $expectedKeys[] = $key;
                self::restoreOrCreateVariant($product->id, (int) $color->id, (int) $size->id, $key);
            }
        }

        $obsoleteQuery = self::where('product_id', $product->id);
        if (!empty($expectedKeys)) {
            $obsoleteQuery->whereNotIn('variant_key', $expectedKeys);
        }

        $obsoleteVariants = $obsoleteQuery->get();
        if ($obsoleteVariants->isNotEmpty()) {
            $obsoleteIds = $obsoleteVariants->pluck('id')->all();
            $referencedIds = array_unique(array_merge(
                DB::table('order_products')->whereIn('variant_id', $obsoleteIds)->pluck('variant_id')->all(),
                DB::table('purchases')->whereIn('variant_id', $obsoleteIds)->pluck('variant_id')->all()
            ));
            $referencedLookup = array_flip(array_map('intval', $referencedIds));

            foreach ($obsoleteVariants as $variant) {
                if (isset($referencedLookup[(int) $variant->id])) {
                    $variant->delete();
                } else {
                    $variant->forceDelete();
                }
            }
        }

        $product->unsetRelation('variants');
    }

    private static function restoreOrCreateVariant(int $productId, int $colorId, ?int $sizeId, string $variantKey): self
    {
        $variant = self::withTrashed()
            ->where('product_id', $productId)
            ->where('variant_key', $variantKey)
            ->first();

        if ($variant) {
            if ($variant->trashed()) {
                $variant->restore();
            }
            return $variant;
        }

        return self::create([
            'product_id' => $productId,
            'color_id' => $colorId,
            'size_id' => $sizeId,
            'variant_key' => $variantKey,
            'stock' => null,
        ]);
    }

    public static function orderedForProduct(Product $product)
    {
        $product->loadMissing('colors', 'sizes');
        $colorOrder = array_flip($product->colors->pluck('id')->all());
        $sizeOrder = array_flip($product->sizes->pluck('id')->all());

        return self::with(['color', 'size'])
            ->where('product_id', $product->id)
            ->whereIn('color_id', $product->colors->pluck('id'))
            ->get()
            ->sortBy(function ($variant) use ($colorOrder, $sizeOrder) {
                $colorPosition = $colorOrder[$variant->color_id] ?? PHP_INT_MAX;
                $sizePosition = $variant->size_id ? ($sizeOrder[$variant->size_id] ?? PHP_INT_MAX) : 0;
                return sprintf('%08d-%08d-%08d', $colorPosition, $sizePosition, $variant->id);
            })
            ->values();
    }
}

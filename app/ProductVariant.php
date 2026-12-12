<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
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

        foreach ($product->colors as $color) {
            if ($product->sizes->isEmpty()) {
                self::firstOrCreate([
                    'product_id' => $product->id,
                    'variant_key' => 'color:' . $color->id . ':size:none',
                ], [
                    'color_id' => $color->id,
                    'size_id' => null,
                    'stock' => null,
                ]);
                continue;
            }

            foreach ($product->sizes as $size) {
                self::firstOrCreate([
                    'product_id' => $product->id,
                    'variant_key' => 'color:' . $color->id . ':size:' . $size->id,
                ], [
                    'color_id' => $color->id,
                    'size_id' => $size->id,
                    'stock' => null,
                ]);
            }
        }
    }
}

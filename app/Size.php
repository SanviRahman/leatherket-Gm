<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class Size extends Model
{
    public function products()
    {
        return $this->belongsToMany(Product::class, 'product_size')->withPivot('stock');
    }

    public function scopeOrdered($query)
    {
        return $query
            ->orderByRaw("CASE WHEN UPPER(sizeName) IN ('XXXS','XXS','XS','S','M','L','XL','XXL','XXXL','3XL','4XL','5XL','6XL','7XL','8XL') THEN 0 WHEN sizeName REGEXP '^[0-9]+$' THEN 1 ELSE 2 END")
            ->orderByRaw("CASE UPPER(sizeName) WHEN 'XXXS' THEN 1 WHEN 'XXS' THEN 2 WHEN 'XS' THEN 3 WHEN 'S' THEN 4 WHEN 'M' THEN 5 WHEN 'L' THEN 6 WHEN 'XL' THEN 7 WHEN 'XXL' THEN 8 WHEN 'XXXL' THEN 9 WHEN '3XL' THEN 9 WHEN '4XL' THEN 10 WHEN '5XL' THEN 11 WHEN '6XL' THEN 12 WHEN '7XL' THEN 13 WHEN '8XL' THEN 14 ELSE 99 END")
            ->orderByRaw("CASE WHEN sizeName REGEXP '^[0-9]+$' THEN CAST(sizeName AS UNSIGNED) END")
            ->orderBy('sizeName');
    }
}

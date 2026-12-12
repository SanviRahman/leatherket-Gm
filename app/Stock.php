<?php

namespace App;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Stock extends Model
{
    public static function overviewRows(): Collection
    {
        $rows = DB::table('stocks')
            ->join('products', 'stocks.product_id', '=', 'products.id')
            ->select('stocks.id', 'stocks.product_id', 'stocks.purchase', 'stocks.stock', 'products.productName', 'products.productCode')
            ->orderByDesc('stocks.created_at')
            ->get();

        $productIds = $rows->pluck('product_id')->unique()->values();
        $products = $productIds->isEmpty()
            ? collect()
            : Product::with(['sizes', 'colors', 'variants'])->whereIn('id', $productIds)->get()->keyBy('id');

        $rows->transform(function ($row) use ($products) {
            $product = $products->get($row->product_id);
            if ($product) {
                $product->setRelation('stockRecord', (object) ['stock' => $row->stock]);
                $row->stock = $product->availableStockTotal();
            }

            return $row;
        });

        return $rows;
    }
}

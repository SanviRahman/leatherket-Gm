<?php

namespace App\Services;

use App\ProductVariant;
use App\Purchase;
use App\Stock;
use Illuminate\Support\Facades\DB;

class PurchaseInventoryService
{
    public function create(Purchase $purchase, int $productId, string $source, ?int $itemId, int $quantity): bool
    {
        return DB::transaction(function () use ($purchase, $productId, $source, $itemId, $quantity) {
            if (!$this->bucketExists($productId, $source, $itemId)) {
                return false;
            }

            $stock = $this->stockRecord($productId, true);
            if (!$this->adjustBucket($stock, $productId, $source, $itemId, $quantity)) {
                return false;
            }

            $stock->purchase = (int) $stock->purchase + $quantity;
            $stock->save();

            $purchase->product_id = $productId;
            $purchase->variant_id = $source === 'variant' ? $itemId : null;
            $purchase->size_id = $source === 'size' ? $itemId : null;
            $purchase->stock_source = $source;
            $purchase->quantity = $quantity;

            return $purchase->save();
        }, 3);
    }

    public function update(Purchase $purchase, int $productId, string $source, ?int $itemId, int $quantity): bool
    {
        $purchaseId = $purchase->id;
        $metadata = $purchase->only(['date', 'invoiceID', 'supplier_id']);

        return DB::transaction(function () use ($purchaseId, $metadata, $productId, $source, $itemId, $quantity) {
            $purchase = Purchase::whereKey($purchaseId)->lockForUpdate()->firstOrFail();
            $oldProductId = (int) $purchase->product_id;
            $oldSource = $purchase->stock_source ?: 'product';
            $oldItemId = $oldSource === 'variant'
                ? ($purchase->variant_id ? (int) $purchase->variant_id : null)
                : ($oldSource === 'size' && $purchase->size_id ? (int) $purchase->size_id : null);
            $oldQuantity = (int) $purchase->quantity;
            $sameBucket = $oldProductId === $productId && $oldSource === $source && $oldItemId === $itemId;

            $oldStock = $this->stockRecord($oldProductId, false);
            if (!$oldStock || (int) $oldStock->purchase < $oldQuantity) {
                return false;
            }

            if ($oldProductId === $productId) {
                if ((int) $oldStock->purchase + $quantity - $oldQuantity < 0) {
                    return false;
                }
                $newStock = $oldStock;
            } else {
                if (!$this->bucketExists($productId, $source, $itemId)
                    || !$this->canAdjustBucket($oldStock, $oldProductId, $oldSource, $oldItemId, -$oldQuantity)) {
                    return false;
                }
                $newStock = $this->stockRecord($productId, true);
            }

            if ($sameBucket) {
                if (!$this->canAdjustBucket($oldStock, $oldProductId, $oldSource, $oldItemId, $quantity - $oldQuantity)) {
                    return false;
                }
                $this->adjustBucket($oldStock, $oldProductId, $oldSource, $oldItemId, $quantity - $oldQuantity);
            } else {
                if (($oldProductId === $productId && !$this->canAdjustBucket($oldStock, $oldProductId, $oldSource, $oldItemId, -$oldQuantity))
                    || !$this->canAdjustBucket($newStock, $productId, $source, $itemId, $quantity)) {
                    return false;
                }
                $this->adjustBucket($oldStock, $oldProductId, $oldSource, $oldItemId, -$oldQuantity);
                $this->adjustBucket($newStock, $productId, $source, $itemId, $quantity);
            }

            if ($oldProductId === $productId) {
                $oldStock->purchase = (int) $oldStock->purchase + $quantity - $oldQuantity;
                $oldStock->save();
            } else {
                $oldStock->purchase = (int) $oldStock->purchase - $oldQuantity;
                $oldStock->save();
                $newStock->purchase = (int) $newStock->purchase + $quantity;
                $newStock->save();
            }

            $purchase->product_id = $productId;
            $purchase->variant_id = $source === 'variant' ? $itemId : null;
            $purchase->size_id = $source === 'size' ? $itemId : null;
            $purchase->stock_source = $source;
            $purchase->quantity = $quantity;
            $purchase->date = $metadata['date'];
            $purchase->invoiceID = $metadata['invoiceID'];
            $purchase->supplier_id = $metadata['supplier_id'];

            return $purchase->save();
        }, 3);
    }

    public function delete(Purchase $purchase): bool
    {
        return DB::transaction(function () use ($purchase) {
            $purchase = Purchase::whereKey($purchase->id)->lockForUpdate()->firstOrFail();
            $productId = (int) $purchase->product_id;
            $source = $purchase->stock_source ?: 'product';
            $itemId = $source === 'variant'
                ? ($purchase->variant_id ? (int) $purchase->variant_id : null)
                : ($source === 'size' && $purchase->size_id ? (int) $purchase->size_id : null);
            $quantity = (int) $purchase->quantity;
            $stock = $this->stockRecord($productId, false);

            if (!$stock || (int) $stock->purchase < $quantity
                || !$this->canAdjustBucket($stock, $productId, $source, $itemId, -$quantity)) {
                return false;
            }

            $this->adjustBucket($stock, $productId, $source, $itemId, -$quantity);
            $stock->purchase = (int) $stock->purchase - $quantity;
            $stock->save();

            return $purchase->delete();
        }, 3);
    }

    private function stockRecord(int $productId, bool $create): ?Stock
    {
        $stock = Stock::where('product_id', $productId)->lockForUpdate()->first();
        if (!$stock && $create) {
            $stock = new Stock();
            $stock->product_id = $productId;
            $stock->purchase = 0;
            $stock->stock = 0;
            $stock->save();
        }

        return $stock;
    }

    private function bucketExists(int $productId, string $source, ?int $itemId): bool
    {
        if ($source === 'product') {
            return true;
        }
        if (!$itemId) {
            return false;
        }
        if ($source === 'variant') {
            return ProductVariant::where('product_id', $productId)->whereKey($itemId)->exists();
        }
        if ($source === 'size') {
            return DB::table('product_size')->where('product_id', $productId)->where('size_id', $itemId)->exists();
        }

        return false;
    }

    private function canAdjustBucket(Stock $stock, int $productId, string $source, ?int $itemId, int $delta): bool
    {
        if ($delta >= 0) {
            return $this->bucketExists($productId, $source, $itemId);
        }

        if ($source === 'product') {
            return (int) $stock->stock >= abs($delta);
        }
        if (!$itemId) {
            return false;
        }
        if ($source === 'variant') {
            $variant = ProductVariant::withTrashed()->where('product_id', $productId)->whereKey($itemId)->lockForUpdate()->first();
            return $variant && $variant->stock !== null && (int) $variant->stock >= abs($delta);
        }
        if ($source === 'size') {
            $sizeStock = DB::table('product_size')->where('product_id', $productId)
                ->where('size_id', $itemId)->lockForUpdate()->first();
            return $sizeStock && $sizeStock->stock !== null && (int) $sizeStock->stock >= abs($delta);
        }

        return false;
    }

    private function adjustBucket(Stock $stock, int $productId, string $source, ?int $itemId, int $delta): bool
    {
        if ($delta === 0) {
            return true;
        }

        if ($source === 'product') {
            $current = (int) $stock->stock;
            if ($delta < 0 && $current < abs($delta)) {
                return false;
            }
            $stock->stock = $current + $delta;
            $stock->save();
            return true;
        }

        if (!$itemId) {
            return false;
        }

        if ($source === 'variant') {
            $variantQuery = $delta < 0 ? ProductVariant::withTrashed() : ProductVariant::query();
            $variant = $variantQuery->where('product_id', $productId)->whereKey($itemId)->lockForUpdate()->first();
            if (!$variant || ($delta < 0 && $variant->stock === null)) {
                return false;
            }

            $current = (int) $variant->stock;
            if ($delta < 0 && $current < abs($delta)) {
                return false;
            }
            $variant->stock = $current + $delta;
            $variant->save();
            return true;
        }

        if ($source === 'size') {
            $sizeStock = DB::table('product_size')->where('product_id', $productId)
                ->where('size_id', $itemId)->lockForUpdate()->first();
            if (!$sizeStock || ($delta < 0 && $sizeStock->stock === null)) {
                return false;
            }

            $current = (int) $sizeStock->stock;
            if ($delta < 0 && $current < abs($delta)) {
                return false;
            }
            DB::table('product_size')->where('product_id', $productId)->where('size_id', $itemId)
                ->update(['stock' => $current + $delta, 'updated_at' => now()]);
            return true;
        }

        return false;
    }
}

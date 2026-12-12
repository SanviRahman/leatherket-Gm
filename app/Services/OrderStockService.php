<?php

namespace App\Services;

use App\Order;
use App\OrderProducts;
use App\ProductVariant;
use App\Stock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class OrderStockService
{
    public function reserve(Order $order): void
    {
        $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ((bool) $lockedOrder->stock_deducted) {
            return;
        }

        $requirements = $this->requirements($lockedOrder, true);
        if (empty($requirements['buckets'])) {
            throw new RuntimeException('Cannot reserve stock for an empty order.');
        }

        $stocks = $this->lockedStocks($requirements['buckets']);
        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'variant') {
                $variant = $requirements['variants']->get($bucket['variant_id']);
                if (!$variant || $variant->stock === null || (int) $variant->stock < $bucket['quantity']) {
                    throw new RuntimeException($this->stockError($bucket, $variant ? (int) $variant->stock : 0));
                }
                DB::table('product_variants')->where('id', $variant->id)->decrement('stock', $bucket['quantity']);
                continue;
            }

            if ($bucket['type'] === 'size') {
                $pivot = $requirements['pivots'][$bucket['product_id'] . ':' . $bucket['size_id']] ?? null;
                if (!$pivot || $pivot->stock === null || (int) $pivot->stock < $bucket['quantity']) {
                    throw new RuntimeException($this->stockError($bucket, $pivot ? (int) $pivot->stock : 0));
                }
                DB::table('product_size')->where('product_id', $bucket['product_id'])
                    ->where('size_id', $bucket['size_id'])->decrement('stock', $bucket['quantity']);
                continue;
            }

            $stock = $stocks->get($bucket['product_id']);
            if (!$stock || (int) $stock->stock < $bucket['quantity']) {
                throw new RuntimeException($this->stockError($bucket, $stock ? (int) $stock->stock : 0));
            }
            DB::table('stocks')->where('product_id', $bucket['product_id'])->decrement('stock', $bucket['quantity']);
        }

        foreach ($requirements['assignments'] as $assignment) {
            $assignment['item']->size_id = $assignment['size_id'];
            $assignment['item']->variant_id = $assignment['variant_id'];
            $assignment['item']->size_stock_deducted = $assignment['uses_size_stock'];
            $assignment['item']->save();
        }

        $lockedOrder->stock_deducted = true;
        $lockedOrder->save();
        $order->stock_deducted = true;
    }

    public function release(Order $order): void
    {
        $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
        if (!(bool) $lockedOrder->stock_deducted) {
            return;
        }

        $requirements = $this->requirements($lockedOrder, true, true);
        $stocks = $this->lockedStocks($requirements['buckets']);

        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'variant') {
                $variant = $requirements['variants']->get($bucket['variant_id']);
                if (!$variant || $variant->stock === null) {
                    Log::warning('Skipped releasing missing or cleared variant inventory.', [
                        'order_id' => $lockedOrder->id,
                        'variant_id' => $bucket['variant_id'],
                        'quantity' => $bucket['quantity'],
                    ]);
                    continue;
                }
                DB::table('product_variants')->where('id', $variant->id)->increment('stock', $bucket['quantity']);
                continue;
            }

            if ($bucket['type'] === 'size') {
                $pivot = $requirements['pivots'][$bucket['product_id'] . ':' . $bucket['size_id']] ?? null;
                if (!$pivot || $pivot->stock === null) {
                    Log::warning('Skipped releasing missing or cleared size inventory.', [
                        'order_id' => $lockedOrder->id,
                        'product_id' => $bucket['product_id'],
                        'size_id' => $bucket['size_id'],
                        'quantity' => $bucket['quantity'],
                    ]);
                    continue;
                }
                DB::table('product_size')->where('product_id', $bucket['product_id'])
                    ->where('size_id', $bucket['size_id'])->increment('stock', $bucket['quantity']);
                continue;
            }

            $stock = $stocks->get($bucket['product_id']);
            if (!$stock) {
                throw new RuntimeException('Missing inventory row for product ID ' . $bucket['product_id'] . '.');
            }
            DB::table('stocks')->where('product_id', $bucket['product_id'])->increment('stock', $bucket['quantity']);
        }

        $lockedOrder->stock_deducted = false;
        $lockedOrder->save();
        $order->stock_deducted = false;
    }

    public function checkAvailability(Order $order, array $queued = []): array
    {
        $current = Order::findOrFail($order->id);
        if ((bool) $current->stock_deducted) {
            return [];
        }

        $requirements = $this->requirements($current, false);
        if (empty($requirements['buckets'])) {
            throw new RuntimeException('Cannot send an empty order to courier.');
        }

        $stocks = $this->lockedStocks($requirements['buckets'], false);
        foreach ($requirements['buckets'] as $key => $bucket) {
            if ($bucket['type'] === 'variant') {
                $variant = $requirements['variants']->get($bucket['variant_id']);
                $available = $variant && $variant->stock !== null ? (int) $variant->stock : 0;
            } elseif ($bucket['type'] === 'size') {
                $pivot = $requirements['pivots'][$bucket['product_id'] . ':' . $bucket['size_id']] ?? null;
                $available = $pivot && $pivot->stock !== null ? (int) $pivot->stock : 0;
            } else {
                $stock = $stocks->get($bucket['product_id']);
                $available = $stock ? (int) $stock->stock : 0;
            }

            $requested = $bucket['quantity'] + (int) ($queued[$key] ?? 0);
            if ($requested > $available) {
                throw new RuntimeException(
                    $this->stockError($bucket, $available, $requested) .
                    ' Update stock or correct order quantity before sending to courier.'
                );
            }
        }

        $result = [];
        foreach ($requirements['buckets'] as $key => $bucket) {
            $result[$key] = $bucket['quantity'];
        }

        return $result;
    }

    public function completeCourierOrder(
        Order $order,
        int $courierId,
        $consignmentId = null,
        $trackingCode = null
    ): void {
        try {
            DB::transaction(function () use ($order, $courierId, $consignmentId, $trackingCode) {
                $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                $this->onStatusChange($locked, 'Completed');
                $locked->courier_id = $courierId;
                $locked->status = 'Completed';
                if ($consignmentId !== null) {
                    $locked->consignment_id = $consignmentId;
                }
                if ($trackingCode !== null) {
                    $locked->tracking_code = $trackingCode;
                }
                $locked->save();
            }, 3);
        } catch (RuntimeException $exception) {
            if ($consignmentId !== null || $trackingCode !== null) {
                DB::transaction(function () use ($order, $courierId, $consignmentId, $trackingCode) {
                    $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
                    $locked->courier_id = $courierId;
                    if ($consignmentId !== null) {
                        $locked->consignment_id = $consignmentId;
                    }
                    if ($trackingCode !== null) {
                        $locked->tracking_code = $trackingCode;
                    }
                    $locked->save();
                }, 3);
            }
            throw new RuntimeException(
                'Courier accepted order #' . $order->id . ', but stock was NOT deducted: ' .
                $exception->getMessage() .
                ' Do not resend the parcel; correct stock and complete this order manually.'
            );
        }
    }

    public function onStatusChange(Order $order, string $newStatus): void
    {
        if (in_array($newStatus, ['Canceled', 'Cancelled', 'Return'], true)) {
            $this->release($order);
            return;
        }

        if ($newStatus === 'Completed') {
            $this->reserve($order);
        }
    }

    private function requirements(Order $order, bool $lock, bool $includeTrashedVariants = false): array
    {
        $items = OrderProducts::where('order_id', $order->id)
            ->orderBy('product_id')->orderBy('size_id')->orderBy('id')->get();

        $resolvedSizes = [];
        $productIds = [];
        $variantIds = [];
        foreach ($items as $item) {
            if ($item->variant_id) {
                $variantIds[] = (int) $item->variant_id;
                $resolvedSizes[$item->id] = $item->size_id ? (int) $item->size_id : null;
                continue;
            }

            $productId = (int) $item->product_id;
            $sizeId = (int) $item->size_id;
            if (!$sizeId && !empty($item->sizeName)) {
                $sizeId = (int) DB::table('product_size')
                    ->join('sizes', 'sizes.id', '=', 'product_size.size_id')
                    ->where('product_size.product_id', $productId)
                    ->where('sizes.sizeName', $item->sizeName)
                    ->value('sizes.id');
            }
            $resolvedSizes[$item->id] = $sizeId ?: null;
            $productIds[] = $productId;
        }

        $productIds = array_values(array_unique($productIds));
        $sizeIds = array_values(array_unique(array_filter($resolvedSizes)));
        $pivotRows = collect();
        if ($productIds && $sizeIds) {
            $pivotQuery = DB::table('product_size')->whereIn('product_id', $productIds)
                ->whereIn('size_id', $sizeIds)->orderBy('product_id')->orderBy('size_id');
            if ($lock) {
                $pivotQuery->lockForUpdate();
            }
            $pivotRows = $pivotQuery->get()->keyBy(function ($row) {
                return $row->product_id . ':' . $row->size_id;
            });
        }

        $variantQuery = ($includeTrashedVariants ? ProductVariant::withTrashed() : ProductVariant::query())
            ->with(['color', 'size'])
            ->whereIn('id', array_values(array_unique($variantIds)))
            ->orderBy('id');
        if ($lock && $variantIds) {
            $variantQuery->lockForUpdate();
        }
        $variants = $variantIds ? $variantQuery->get()->keyBy('id') : collect();

        $buckets = [];
        $assignments = [];
        foreach ($items as $item) {
            $productId = (int) $item->product_id;
            $sizeId = $resolvedSizes[$item->id] ?? null;
            $variant = $item->variant_id ? $variants->get((int) $item->variant_id) : null;
            if ($item->variant_id && (!$variant || (int) $variant->product_id !== $productId)) {
                if ($includeTrashedVariants) {
                    Log::warning('Skipped missing variant during stock release.', [
                        'order_id' => $order->id,
                        'order_product_id' => $item->id,
                        'variant_id' => $item->variant_id,
                    ]);
                    continue;
                }
                throw new RuntimeException('A selected product variant is no longer available.');
            }
            if ($variant && !$sizeId && $variant->size_id) {
                $sizeId = (int) $variant->size_id;
            }

            $usesSizeStock = !$variant && (bool) $item->size_stock_deducted;
            $pivot = $sizeId ? $pivotRows->get($productId . ':' . $sizeId) : null;
            if (!$includeTrashedVariants && $usesSizeStock && (!$pivot || $pivot->stock === null)) {
                throw new RuntimeException('Missing size inventory for product ID ' . $productId . ', size ID ' . $sizeId . '.');
            }

            $quantity = (int) $item->quantity * max(1, (int) $item->stock_units);
            if ($quantity <= 0) {
                throw new RuntimeException('Invalid ordered quantity for product ID ' . $productId . '.');
            }

            if ($variant) {
                $key = 'variant:' . $variant->id;
                $type = 'variant';
                $bucketSizeId = $variant->size_id ? (int) $variant->size_id : null;
                $sizeName = optional($variant->size)->sizeName ?: $item->sizeName;
                $colorName = optional($variant->color)->colorName ?: $item->colorName;
                $variantId = (int) $variant->id;
            } elseif ($usesSizeStock) {
                $key = 'size:' . $productId . ':' . $sizeId;
                $type = 'size';
                $bucketSizeId = $sizeId;
                $sizeName = $item->sizeName;
                $colorName = $item->colorName;
                $variantId = null;
            } else {
                $key = 'product:' . $productId;
                $type = 'product';
                $bucketSizeId = null;
                $sizeName = $item->sizeName;
                $colorName = $item->colorName;
                $variantId = null;
            }

            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'type' => $type,
                    'product_id' => $productId,
                    'variant_id' => $variantId,
                    'size_id' => $bucketSizeId,
                    'size_name' => $sizeName,
                    'color_name' => $colorName,
                    'quantity' => 0,
                ];
            }
            $buckets[$key]['quantity'] += $quantity;
            $assignments[$item->id] = [
                'item' => $item,
                'size_id' => $sizeId,
                'variant_id' => $variantId,
                'uses_size_stock' => (bool) $usesSizeStock,
            ];
        }

        ksort($buckets);
        return [
            'buckets' => $buckets,
            'assignments' => $assignments,
            'pivots' => $pivotRows->all(),
            'variants' => $variants,
        ];
    }

    private function lockedStocks(array $buckets, bool $lock = true)
    {
        $productIds = [];
        foreach ($buckets as $bucket) {
            if ($bucket['type'] === 'product') {
                $productIds[] = $bucket['product_id'];
            }
        }

        if (!$productIds) {
            return collect();
        }

        $query = Stock::whereIn('product_id', array_values(array_unique($productIds)))->orderBy('product_id');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->get()->keyBy('product_id');
    }

    private function stockError(array $bucket, int $available, ?int $requested = null): string
    {
        $requested = $requested ?? $bucket['quantity'];
        $label = 'product ID ' . $bucket['product_id'];
        if ($bucket['type'] === 'variant') {
            $label .= ', color ' . ($bucket['color_name'] ?: 'unknown');
            if (!empty($bucket['size_name'])) {
                $label .= ', size ' . $bucket['size_name'];
            }
        } elseif ($bucket['type'] === 'size') {
            $label .= ', size ' . ($bucket['size_name'] ?: 'ID ' . $bucket['size_id']);
        }

        return 'Insufficient stock for ' . $label . '. Available: ' . $available . ', required: ' . $requested . '.';
    }
}

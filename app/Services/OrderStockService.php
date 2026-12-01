<?php

namespace App\Services;

use App\Order;
use App\OrderProducts;
use App\Stock;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderStockService
{
    public function reserve(Order $order): void
    {
        $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
        if ((bool) $lockedOrder->stock_deducted) {
            return;
        }

        $requirements = $this->requirements($lockedOrder, 'current', true);
        if (empty($requirements['buckets'])) {
            throw new RuntimeException('Cannot reserve stock for an empty order.');
        }

        $productIds = [];
        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'product') {
                $productIds[] = $bucket['product_id'];
            }
        }

        $stocks = $productIds
            ? Stock::whereIn('product_id', array_unique($productIds))->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id')
            : collect();

        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'size') {
                $pivot = $requirements['pivots'][$bucket['product_id'] . ':' . $bucket['size_id']] ?? null;
                if (!$pivot || (int) $pivot->stock < $bucket['quantity']) {
                    $available = $pivot ? (int) $pivot->stock : 0;
                    throw new RuntimeException($this->stockError($bucket, $available));
                }
                DB::table('product_size')->where('product_id', $bucket['product_id'])->where('size_id', $bucket['size_id'])->update([
                    'stock' => (int) $pivot->stock - $bucket['quantity'],
                    'updated_at' => now(),
                ]);
            } else {
                $stock = $stocks->get($bucket['product_id']);
                if (!$stock || (int) $stock->stock < $bucket['quantity']) {
                    $available = $stock ? (int) $stock->stock : 0;
                    throw new RuntimeException($this->stockError($bucket, $available));
                }
                $stock->stock = (int) $stock->stock - $bucket['quantity'];
                $stock->save();
            }
        }

        foreach ($requirements['assignments'] as $assignment) {
            $assignment['item']->size_id = $assignment['size_id'];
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

        $requirements = $this->requirements($lockedOrder, 'recorded', true);
        $productIds = [];
        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'product') {
                $productIds[] = $bucket['product_id'];
            }
        }

        $stocks = $productIds
            ? Stock::whereIn('product_id', array_unique($productIds))->orderBy('product_id')->lockForUpdate()->get()->keyBy('product_id')
            : collect();

        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'size') {
                $pivot = $requirements['pivots'][$bucket['product_id'] . ':' . $bucket['size_id']] ?? null;
                if (!$pivot) {
                    throw new RuntimeException('Missing size inventory for product ID ' . $bucket['product_id'] . ', size ID ' . $bucket['size_id'] . '.');
                }
                DB::table('product_size')->where('product_id', $bucket['product_id'])->where('size_id', $bucket['size_id'])->update([
                    'stock' => max(0, (int) $pivot->stock) + $bucket['quantity'],
                    'updated_at' => now(),
                ]);
            } else {
                $stock = $stocks->get($bucket['product_id']);
                if (!$stock) {
                    throw new RuntimeException('Missing inventory row for product ID ' . $bucket['product_id'] . '.');
                }
                $stock->stock = (int) $stock->stock + $bucket['quantity'];
                $stock->save();
            }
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

        $requirements = $this->requirements($current, 'current', false);
        if (empty($requirements['buckets'])) {
            throw new RuntimeException('Cannot send an empty order to courier.');
        }

        $productIds = [];
        foreach ($requirements['buckets'] as $bucket) {
            if ($bucket['type'] === 'product') {
                $productIds[] = $bucket['product_id'];
            }
        }
        $stocks = $productIds
            ? Stock::whereIn('product_id', array_unique($productIds))->get()->keyBy('product_id')
            : collect();

        foreach ($requirements['buckets'] as $key => $bucket) {
            if ($bucket['type'] === 'size') {
                $pivot = $requirements['pivots'][$bucket['product_id'] . ':' . $bucket['size_id']] ?? null;
                $available = $pivot ? (int) $pivot->stock : 0;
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

    private function requirements(Order $order, string $source, bool $lock): array
    {
        $items = OrderProducts::where('order_id', $order->id)
            ->orderBy('product_id')->orderBy('size_id')->orderBy('id')->get();

        $resolvedSizes = [];
        $productIds = [];
        foreach ($items as $item) {
            $productId = (int) $item->product_id;
            $productIds[] = $productId;
            $sizeId = (int) $item->size_id;
            if (!$sizeId && !empty($item->sizeName)) {
                $sizeId = (int) DB::table('product_size')
                    ->join('sizes', 'sizes.id', '=', 'product_size.size_id')
                    ->where('product_size.product_id', $productId)
                    ->where('sizes.sizeName', $item->sizeName)
                    ->value('sizes.id');
            }
            $resolvedSizes[$item->id] = $sizeId ?: null;
            if ($sizeId && ($source === 'current' || (bool) $item->size_stock_deducted)) {
                $productIds[] = $productId;
            }
        }

        $productIds = array_values(array_unique($productIds));
        $pivotRows = collect();
        if ($source === 'current' || $items->contains(function ($item) {
            return (bool) $item->size_stock_deducted;
        })) {
            $pivotQuery = DB::table('product_size')->whereIn('product_id', $productIds)
                ->orderBy('product_id')->orderBy('size_id');
            if ($lock) {
                $pivotQuery->lockForUpdate();
            }
            $pivotRows = $pivotQuery->get()->keyBy(function ($row) {
                return $row->product_id . ':' . $row->size_id;
            });
        }

        $buckets = [];
        $assignments = [];
        foreach ($items as $item) {
            $productId = (int) $item->product_id;
            $sizeId = $resolvedSizes[$item->id];
            $pivot = $sizeId ? $pivotRows->get($productId . ':' . $sizeId) : null;
            $usesSizeStock = (bool) $item->size_stock_deducted;

            if ($usesSizeStock && !$pivot) {
                throw new RuntimeException('Missing size inventory for product ID ' . $productId . ', size ID ' . $sizeId . '.');
            }

            $quantity = (int) $item->quantity * max(1, (int) $item->stock_units);
            if ($quantity <= 0) {
                throw new RuntimeException('Invalid ordered quantity for product ID ' . $productId . '.');
            }

            $key = $usesSizeStock ? 'size:' . $productId . ':' . $sizeId : 'product:' . $productId;
            if (!isset($buckets[$key])) {
                $buckets[$key] = [
                    'type' => $usesSizeStock ? 'size' : 'product',
                    'product_id' => $productId,
                    'size_id' => $usesSizeStock ? $sizeId : null,
                    'size_name' => $item->sizeName,
                    'quantity' => 0,
                ];
            }
            $buckets[$key]['quantity'] += $quantity;
            $assignments[$item->id] = [
                'item' => $item,
                'size_id' => $sizeId,
                'uses_size_stock' => (bool) $usesSizeStock,
            ];
        }

        ksort($buckets);
        return [
            'buckets' => $buckets,
            'assignments' => $assignments,
            'pivots' => $pivotRows->all(),
        ];
    }

    private function stockError(array $bucket, int $available, ?int $requested = null): string
    {
        $requested = $requested ?? $bucket['quantity'];
        $label = 'product ID ' . $bucket['product_id'];
        if ($bucket['type'] === 'size') {
            $label .= ', size ' . ($bucket['size_name'] ?: 'ID ' . $bucket['size_id']);
        }

        return 'Insufficient stock for ' . $label . '. Available: ' . $available . ', required: ' . $requested . '.';
    }
}

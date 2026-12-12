<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Option;
use App\OrderProducts;
use App\Product;
use App\ProductVariant;
use App\Purchase;
use App\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class StockController extends Controller
{
    public function index()
    {
        return view('admin.stock.index');
    }

    public function show($id)
    {
        return ['data' => Stock::overviewRows()];
    }

    public function edit($id)
    {
        $stock = Stock::findOrFail($id);
        $product = Product::with(['sizes', 'orderedColors', 'variants.color', 'variants.size', 'options'])->findOrFail($stock->product_id);
        if ($product->colors->isNotEmpty()) {
            $expectedCount = $product->colors->count() * max(1, $product->sizes->count());
            if ($product->variants->count() !== $expectedCount) {
                ProductVariant::syncForProduct($product);
                $product->load(['sizes', 'orderedColors', 'variants.color', 'variants.size']);
            }
        }
        $colors = $product->orderedColors;
        $product->setRelation('colors', $colors);
        $variantLookup = $product->variants->keyBy('variant_key');
        $options = Option::where('status', 'Active')
            ->orWhereIn('id', $product->options->pluck('id'))
            ->orderBy('optionName')
            ->get();

        return view('admin.stock.edit', compact('stock', 'product', 'options', 'variantLookup', 'colors'));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'operation' => 'required|in:keep,add,subtract,set',
            'quantity' => 'nullable|integer|min:0|max:100000000',
            'purchase_total' => 'required|integer|min:0|max:100000000',
            'size_stock' => 'nullable|array',
            'size_stock.*' => 'nullable|integer|min:0|max:100000000',
            'variant_stock' => 'nullable|array',
            'variant_stock.*' => 'nullable|integer|min:0|max:100000000',
            'proOption' => 'nullable|array',
            'proOption.*' => 'integer|exists:options,id',
            'optionPrices' => 'nullable|array',
            'optionPrices.*' => 'nullable|numeric|min:0',
        ]);

        try {
            DB::transaction(function () use ($id, $data) {
                $stock = Stock::whereKey($id)->lockForUpdate()->firstOrFail();
                $product = Product::findOrFail($stock->product_id);

                foreach ($data['size_stock'] ?? [] as $sizeId => $quantity) {
                    if ($quantity === null && (
                        Purchase::where('product_id', $product->id)->where('stock_source', 'size')->where('size_id', $sizeId)->exists()
                        || OrderProducts::where('product_id', $product->id)->where('size_id', $sizeId)->where('size_stock_deducted', true)->exists()
                    )) {
                        continue;
                    }

                    $sizeStock = DB::table('product_size')->where('product_id', $product->id)
                        ->where('size_id', $sizeId)->lockForUpdate()->first();
                    if (!$sizeStock) {
                        continue;
                    }
                    DB::table('product_size')->where('product_id', $product->id)
                        ->where('size_id', $sizeId)
                        ->update(['stock' => $quantity === null ? null : (int) $quantity, 'updated_at' => now()]);
                }

                foreach ($data['variant_stock'] ?? [] as $variantId => $quantity) {
                    $variant = ProductVariant::where('product_id', $product->id)
                        ->whereKey($variantId)->lockForUpdate()->first();
                    if (!$variant) {
                        continue;
                    }

                    if ($quantity === null && (
                        Purchase::where('variant_id', $variant->id)->exists()
                        || OrderProducts::where('variant_id', $variant->id)->exists()
                    )) {
                        continue;
                    }

                    $variant->stock = $quantity === null ? null : (int) $quantity;
                    $variant->save();
                }

                $product->load(['colors', 'sizes', 'variants', 'stockRecord']);
                $old = (int) $stock->stock;
                $baseStock = max(0, $old);
                $oldPurchase = (int) $stock->purchase;
                $new = $old;
                $amount = (int) ($data['quantity'] ?? 0);

                if (!$product->usesSharedStock() && ($data['operation'] === 'set' || ($data['operation'] !== 'keep' && $amount > 0))) {
                    throw new RuntimeException('Shared Stock Adjustment applies only when no variations are set or at least one variation is left blank to use Shared Stock. Update the specific variation quantities below instead.');
                }

                if ($data['operation'] === 'add') {
                    $new = $baseStock + $amount;
                } elseif ($data['operation'] === 'subtract') {
                    $new = $baseStock - $amount;
                } elseif ($data['operation'] === 'set') {
                    $new = $amount;
                }

                if ($new < 0 || $new > 100000000) {
                    throw new RuntimeException('Available Stock must remain between 0 and 100,000,000.');
                }

                $stock->stock = $new;
                $stock->purchase = (int) $data['purchase_total'];
                $stock->save();

                $optionSync = [];
                foreach ($data['proOption'] ?? [] as $optionId) {
                    $optionSync[(int) $optionId] = [
                        'price' => (float) ($data['optionPrices'][$optionId] ?? 0),
                    ];
                }
                $product->options()->sync($optionSync);

                Log::info('Admin inventory adjustment', [
                    'user_id' => auth()->id(), 'stock_id' => $stock->id,
                    'product_id' => $stock->product_id, 'old' => $old, 'new' => $new,
                    'operation' => $data['operation'],
                    'purchase_old' => $oldPurchase, 'purchase_new' => (int) $data['purchase_total'],
                ]);
            }, 3);

            return redirect()->route('admin.stock.edit', $id)->with('success', 'Stock and product variations updated.');
        } catch (RuntimeException $e) {
            return redirect()->route('admin.stock.edit', $id)->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        try {
            DB::transaction(function () use ($id) {
                $stock = Stock::whereKey($id)->lockForUpdate()->firstOrFail();
                if ((int) $stock->stock !== 0 || (int) $stock->purchase !== 0
                    || Purchase::where('product_id', $stock->product_id)->exists()
                    || OrderProducts::where('product_id', $stock->product_id)->exists()
                    || DB::table('product_size')->where('product_id', $stock->product_id)->whereNotNull('stock')->exists()
                    || ProductVariant::where('product_id', $stock->product_id)->whereNotNull('stock')->where('stock', '>', 0)->exists()) {
                    throw new RuntimeException('Cannot delete stock with available quantity or purchase/order history. Use Edit to adjust stock.');
                }
                Log::warning('Admin deleted empty inventory row', [
                    'user_id' => auth()->id(), 'stock_id' => $stock->id, 'product_id' => $stock->product_id,
                ]);
                $stock->delete();
            }, 3);
            return response()->json(['status' => 'success', 'message' => 'Unused stock record deleted.']);
        } catch (RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }
    }
}

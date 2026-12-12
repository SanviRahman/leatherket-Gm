<?php

namespace App\Http\Controllers\Manager;

use App\Http\Controllers\Controller;
use App\Product;
use App\ProductVariant;
use App\Purchase;
use App\Services\PurchaseInventoryService;
use App\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseController extends Controller
{
    public function index()
    {
        if (Product::exists()) {
            return view('manager.purchase.index');
        }

        return redirect()->route('manager.product.index');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'invoiceID' => 'required',
            'productID' => 'required|exists:products,id',
            'supplierID' => 'required|exists:suppliers,id',
            'stockSource' => 'required|in:product,size,variant',
            'stockItemID' => 'nullable|integer',
            'quantity' => 'required|integer|min:1',
        ]);

        $purchase = new Purchase();
        $purchase->date = $data['date'];
        $purchase->invoiceID = $data['invoiceID'];
        $purchase->supplier_id = $data['supplierID'];
        $result = app(PurchaseInventoryService::class)->create(
            $purchase,
            (int) $data['productID'],
            $data['stockSource'],
            isset($data['stockItemID']) ? (int) $data['stockItemID'] : null,
            (int) $data['quantity']
        );

        return response()->json([
            'status' => $result ? 'success' : 'failed',
            'message' => $result ? 'Successfully Add Purchase' : 'The selected stock item is unavailable.',
        ]);
    }

    public function show($id)
    {
        return ['data' => DB::table('purchases')
            ->select(
                'purchases.*',
                'suppliers.supplierName',
                'products.productName',
                DB::raw("CASE WHEN purchases.stock_source = 'variant' THEN CONCAT_WS(' / ', colors.colorName, sizes.sizeName) WHEN purchases.stock_source = 'size' THEN purchase_sizes.sizeName ELSE 'Shared Stock' END AS variantName")
            )
            ->join('suppliers', 'purchases.supplier_id', '=', 'suppliers.id')
            ->join('products', 'purchases.product_id', '=', 'products.id')
            ->leftJoin('product_variants', 'purchases.variant_id', '=', 'product_variants.id')
            ->leftJoin('colors', 'product_variants.color_id', '=', 'colors.id')
            ->leftJoin('sizes', 'product_variants.size_id', '=', 'sizes.id')
            ->leftJoin('sizes as purchase_sizes', 'purchases.size_id', '=', 'purchase_sizes.id')
            ->latest('purchases.created_at')->get()];
    }

    public function edit($id)
    {
        $purchase = DB::table('purchases')
            ->select(
                'purchases.*',
                'suppliers.supplierName',
                'products.productName',
                DB::raw("CASE WHEN purchases.stock_source = 'variant' THEN purchases.variant_id WHEN purchases.stock_source = 'size' THEN purchases.size_id ELSE NULL END AS stockItemID")
            )
            ->join('suppliers', 'purchases.supplier_id', '=', 'suppliers.id')
            ->join('products', 'purchases.product_id', '=', 'products.id')
            ->where('purchases.id', $id)->first();

        return response()->json($purchase);
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'date' => 'required|date',
            'invoiceID' => 'required',
            'productID' => 'required|exists:products,id',
            'supplierID' => 'required|exists:suppliers,id',
            'stockSource' => 'required|in:product,size,variant',
            'stockItemID' => 'nullable|integer',
            'quantity' => 'required|integer|min:1',
        ]);

        $purchase = Purchase::findOrFail($id);
        $purchase->date = $data['date'];
        $purchase->invoiceID = $data['invoiceID'];
        $purchase->supplier_id = $data['supplierID'];
        $result = app(PurchaseInventoryService::class)->update(
            $purchase,
            (int) $data['productID'],
            $data['stockSource'],
            isset($data['stockItemID']) ? (int) $data['stockItemID'] : null,
            (int) $data['quantity']
        );
        return response()->json([
            'status' => $result ? 'success' : 'failed',
            'message' => $result ? 'Successfully Update Purchase' : 'The previous stock quantity is no longer available or the selected stock item is invalid.',
        ]);
    }

    public function destroy($id)
    {
        $result = app(PurchaseInventoryService::class)->delete(Purchase::findOrFail($id));

        return response()->json([
            'status' => $result ? 'success' : 'failed',
            'message' => $result ? 'Successfully Delete Purchase' : 'This purchase quantity is no longer available in its stock source.',
        ]);
    }

    public function supplier(Request $request)
    {
        $suppliers = $request->filled('q')
            ? Supplier::where('supplierName', 'like', '%' . $request->q . '%')->get()
            : Supplier::all();

        return response()->json($suppliers->map(function ($supplier) {
            return ['id' => $supplier->id, 'text' => $supplier->supplierName];
        })->values());
    }

    public function product(Request $request)
    {
        $products = $request->filled('q')
            ? Product::where('productName', 'like', '%' . $request->q . '%')->get()
            : Product::all();

        return response()->json($products->map(function ($product) {
            return ['id' => $product->id, 'text' => $product->productName];
        })->values());
    }

    public function variants(Request $request)
    {
        $product = Product::with(['colors', 'sizes'])->findOrFail($request->input('product_id'));
        $items = collect();

        if ($product->colors->isNotEmpty()) {
            $items = ProductVariant::with(['color', 'size'])->where('product_id', $product->id)
                ->whereIn('color_id', $product->colors->pluck('id'))->orderBy('id')->get()->map(function ($variant) {
                    return ['id' => $variant->id, 'text' => $variant->label(), 'source' => 'variant'];
                });
        }

        if ($product->sizes->isNotEmpty()) {
            $sizeItems = $product->sizes->map(function ($size) use ($product) {
                return [
                    'id' => $size->id,
                    'text' => $product->colors->isNotEmpty() ? 'Size fallback: ' . $size->sizeName : $size->sizeName,
                    'source' => 'size',
                ];
            });
            $items = $items->merge($sizeItems);
        }

        $label = $product->colors->isNotEmpty() && $product->sizes->isNotEmpty()
            ? 'Select Color / Size Stock'
            : ($product->colors->isNotEmpty() ? 'Select Color Stock' : 'Select Size Stock');

        return response()->json([
            'source' => $items->isEmpty() ? 'product' : 'mixed',
            'label' => $label,
            'data' => $items->values(),
        ]);
    }
}

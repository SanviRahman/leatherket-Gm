<?php

namespace App\Http\Controllers;

use App\Customer;
use App\Notification;
use App\Order;
use App\OrderProducts;
use App\Ip;
use App\Color;
use App\Option;
use App\Size;
use App\Product;
use App\Campaign;
use App\ShippingCharge;
use App\User;
use Illuminate\Http\Request;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Setting;
use App\Support\OptionStockQuantity;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Http\Response|\Illuminate\View\View
     */
    public function index()
    {
        session_start();
        error_reporting(0);
        $charge = ShippingCharge::first();
        $_SESSION['delivery'] =  0;
        // if(!$_SESSION['delivery']){
        //   // $_SESSION['delivery'] =  $$charge->charge??0;
        //     $_SESSION['delivery'] =  0;
        // }

        return view('website.checkout');
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }


    public function store(Request $request)
    {
        try {
            $request->validate(['id' => 'required|exists:products,id'], [
                'id.required' => 'Product ID is required.',
                'id.exists' => 'The selected product does not exist.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation failed',
                'errors' => $e->validator->errors(),
            ], 422);
        }

        $product = Product::visible()->with(['stockRecord', 'sizes', 'colors', 'variants', 'options'])->findOrFail($request->id);
        $qty = filter_var($request->input('quantity', 1), FILTER_VALIDATE_INT);
        if ($qty === false || $qty < 1) {
            return response()->json(['status' => 'error', 'message' => 'Please select a valid quantity.'], 422);
        }

        $hasSizes = $product->sizes->isNotEmpty();
        $activeSizes = $product->sizes->where('status', 'Active');
        $hasColors = $product->colors->isNotEmpty();
        $activeColors = $product->colors->where('status', 'Active');
        if ($hasColors && $activeColors->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'No active colors are available for this product.'], 422);
        }
        if ($hasSizes && $activeSizes->isEmpty()) {
            return response()->json(['status' => 'error', 'message' => 'No active sizes are available for this product.'], 422);
        }

        $rules = [];
        $messages = [];
        if ($hasColors) {
            $rules['color_id'] = 'required|exists:colors,id';
            $messages['color_id.required'] = 'Please select a color.';
            $messages['color_id.exists'] = 'The selected color is invalid.';
        }
        if ($hasSizes) {
            $rules['size_id'] = 'required|exists:sizes,id';
            $messages['size_id.required'] = 'Please select a size.';
            $messages['size_id.exists'] = 'The selected size is invalid.';
        }
        if ($product->options->isNotEmpty()) {
            $rules['option_id'] = 'required|exists:options,id';
            $messages['option_id.required'] = 'Please select an option.';
            $messages['option_id.exists'] = 'The selected option is invalid.';
        }
        if ($rules) {
            try {
                $request->validate($rules, $messages);
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->validator->errors()->first(),
                    'errors' => $e->validator->errors(),
                ], 422);
            }
        }

        $color = null;
        $size = null;
        $option = null;
        if ($request->color_id) {
            $color = $activeColors->firstWhere('id', (int) $request->color_id);
            if (!$color) {
                return response()->json(['status' => 'error', 'message' => 'The selected color is unavailable for this product.'], 422);
            }
        }
        if ($request->size_id) {
            $size = $activeSizes->firstWhere('id', (int) $request->size_id);
            if (!$size) {
                return response()->json(['status' => 'error', 'message' => 'The selected size is inactive or unavailable for this product.'], 422);
            }
        }
        $price = (float) $product->price();
        if ($request->option_id) {
            $option = $product->options->firstWhere('id', (int) $request->option_id);
            if (!$option) {
                return response()->json(['status' => 'error', 'message' => 'The selected option is unavailable for this product.'], 422);
            }
            if ($option->pivot->price !== null && is_numeric($option->pivot->price)) {
                $price = (float) $option->pivot->price;
            }
        }

        if ((int) $product->isStockOut === 1) {
            return response()->json(['status' => 'error', 'message' => 'This product is sold out.'], 422);
        }
        $stockUnits = OptionStockQuantity::fromName($option->optionName ?? null);
        $inventory = $this->cartInventory($product, $size ? $size->id : null, null, $color ? $color->id : null);
        if ($inventory['stock'] <= 0) {
            return response()->json(['status' => 'error', 'message' => 'This size is sold out.'], 422);
        }
        if (($qty * $stockUnits) + $inventory['in_cart'] > $inventory['stock']) {
            return response()->json([
                'status' => 'error',
                'message' => 'Only ' . $inventory['stock'] . ' item(s) are in stock for the selected variation.',
            ], 422);
        }

        Cart::add([
            'id' => $product->id,
            'name' => $product->productName,
            'qty' => $qty,
            'isFreeDelivery' => $product->isFreeDelivery,
            'price' => $price,
            'options' => [
                'colorName' => $color->colorName ?? null,
                'colorId' => $color->id ?? null,
                'sizeName' => $size->sizeName ?? null,
                'sizeId' => $size->id ?? null,
                'optionName' => $option->optionName ?? null,
                'optionId' => $option->id ?? null,
                'stockUnits' => $stockUnits,
            ],
        ])->associate(Product::class);

        $updatedInventory = $this->cartInventory($product, $size ? $size->id : null, null, $color ? $color->id : null);
        return response()->json([
            'status' => 'success',
            'message' => 'Product added to cart successfully.',
            'cart' => Cart::content(),
            'available_stock' => $updatedInventory['stock'],
            'in_cart' => $updatedInventory['in_cart'],
            'remaining_stock' => $updatedInventory['remaining_stock'],
            'size_id' => $size->id ?? null,
            'color_id' => $color->id ?? null,
        ]);
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        Cart::remove($id);
        $response['reload'] = 'true';
        if (Cart::count() > 0 ){
            $response['reload'] = 'false';
        }
        $response['status'] = 'success';
        $response['message'] = 'Successfully Add Product';
        return response()->json($response, 201);
    }

    public function mini_cart()
    {
        $response['count'] = Cart::count();
        $response['data'] = Cart::content();
        return response()->json($response, 200);
    }
    public function miniCart()
    {
        return view('partials.mini_cart');
    
    }

    public function updateQuantity(Request $request)
    {
        // Existing checkout shipping/discount changes request a summary refresh with (0, 0).
        // This is read-only and must not be treated as a stock-changing request.
        if ((string) $request->input('key', '') === '0' && (string) $request->input('quantity', '') === '0') {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                session_start();
            }
            return $this->renderCart();
        }
        $validated = $request->validate([
            'key' => 'required|string',
            'quantity' => 'required|integer|min:1|max:10',
        ]);
        $item = Cart::get($validated['key']);
        if (!$item) {
            return response()->json(['message' => 'Cart item not found.'], 404);
        }
        $product = Product::visible()->with(['stockRecord', 'sizes', 'colors', 'variants'])->find($item->id);
        if (!$product || (int) $product->isStockOut === 1) {
            return response()->json(['message' => 'This product is no longer available.'], 422);
        }
        $sizeId = $this->resolveCartSizeId($product, $item);
        if ($product->sizes->isNotEmpty()) {
            $size = $sizeId ? $product->sizes->firstWhere('id', $sizeId) : null;
            if (!$size || $size->status !== 'Active') {
                return response()->json(['message' => 'The selected size is no longer available.'], 422);
            }
        }
        $colorId = $this->resolveCartColorId($product, $item);
        $inventory = $this->cartInventory($product, $sizeId, $item->rowId, $colorId);
        if (((int) $validated['quantity'] * $this->stockUnitsForCartItem($item)) + $inventory['in_cart'] > $inventory['stock']) {
            return response()->json([
                'message' => 'Only ' . $inventory['stock'] . ' item(s) are in stock for the selected size.'
            ], 422);
        }
        Cart::update($item->rowId, (int) $validated['quantity']);
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }
         // Calculate delivery discount if any product has free delivery
        $freeDeliveryDiscount = 0;
        foreach (Cart::content() as $item) {
            if( $item->model->isFreeDelivery) {
                $freeDeliveryDiscount = $_SESSION['delivery']; // discount equals delivery charge
                break; // only need to apply once
            }
        }
        ?>
        <aside class="card">
            <article class="card-body">
                <header class="mb-4">
                    <h4 class="card-title" style="font-size: 16px;">আপনার অর্ডার (<?php echo Cart::count(); ?> items)</h4>
                </header>
                <div class="row">
                    <div class="table-responsive bg-white">
                        <table class="table border-bottom">
                            <thead>
                            <tr>
                                <th class="product-image">Image</th>
                                <th class="product-name">Product</th>
                                <th class="product-price">Price</th>
                                <th class="product-quanity">Quantity</th>
                                <th class="product-total">Total</th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach(Cart::content() as $item) {  ?>
                                <tr class="cart-item">
                                    <td class="product-image" style="display: flex; flex-direction: row-reverse;">
                                        <a href="#" >
                                            <img class="lazyload" src="<?php echo \App\Support\PublicMedia::url('product/thumbnail/'.$item->model->productImage) ?>" style="max-width: 50px">
                                        </a>
                                        <button href="#"  onclick="removeFromCart('<?php echo $item->rowId ?>')" class="btn btn-danger btn-sm">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>

                                    <td class="product-name">
                                        <span class="d-block"><?php echo e($item->model->productName) ?></span>
                                        <small class="lk-cart-stock">Stock: <?php $colorId = $this->resolveCartColorId($item->model, $item); $sizeId = $this->resolveCartSizeId($item->model, $item); echo $item->model->isSoldOutForVariant($colorId, $sizeId) ? 0 : $item->model->availableStockForVariant($colorId, $sizeId); ?> pcs</small>
                                           
                                        <?php if($item->options->colorName){ ?>
                                            <small class="text-muted">Color: <?php echo $item->options->colorName; ?></small>
                                        <?php } ?>
                                        <?php if($item->options->sizeName){ ?>
                                            <small class="text-muted">Size: <?php echo $item->options->sizeName; ?></small>
                                        <?php } ?>
                                        <?php if($item->options->optionName){ ?>
                                            <small class="text-muted">Option: <?php echo $item->options->optionName; ?></small>
                                        <?php } ?>
                                    </td>

                                    <td class="product-price">
                                        <span class="d-block">TK <?php echo $item->price ?></span>
                                    </td>

                                    <td class="product-quantity">
                                        <div class="input-group input-spinner">
                                            <div class="input-group-prepend">
                                                <button class="btn btn-light btn-number" type="button" data-type="plus" data-field="quantity[<?php echo $item->id ?>]"> + </button>
                                            </div>
                                            <input type="text" name="quantity[<?php echo $item->id ?>]" class="form-control input-number" placeholder="1" value="<?php echo $item->qty ?>" min="1" max="<?php echo $this->maxCartQuantity($item); ?>" onchange="updateQuantity('<?php echo $item->rowId ?>', this)">
                                            <div class="input-group-append">
                                                <button class="btn btn-light btn-number" type="button" data-type="minus"  data-field="quantity[<?php echo $item->id ?>]"> − </button>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="product-total">
                                        <span>TK <?php echo number_format((float) $item->price * (int) $item->qty, 2); ?></span>
                                    </td>

                                </tr>
                            <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
            <article class="card-body border-top">
                <dl class="row">
                    <dt class="col-sm-8">Subtotal: </dt>
                    <dd class="col-sm-4 text-right"><strong>TK <?php echo Cart::total('0') ?></strong></dd>

                    <dt class="col-sm-8">Delivery charge: </dt>
                    <dd class="col-sm-4 text-danger text-right"><strong>TK <?php echo $_SESSION['delivery'] ?></strong></dd>
                    
                    <dt class="col-sm-8">Discount: </dt>
                    <dd class="col-sm-4 text-success text-right"><strong>- TK <?php echo $freeDeliveryDiscount ?></strong></dd>

                    <dt class="col-sm-8">Total Taka:</dt>
                    <dd class="col-sm-4 text-right"><strong class="h5 text-dark">  <?php echo Cart::subtotal('0','','') - $freeDeliveryDiscount + $_SESSION['delivery']; ?></strong></dd>
                </dl>

            </article>
            <script type="text/javascript">
                cartQuantityInitialize();
            </script>

        </aside>
    <?php }

    public function updateDeliveryCharge(Request $request)
    {
        session_start();
        $_SESSION['delivery'] = $request->selectCourier;

    }

    public function placeOrder(Request $request)
    {
        $request->validate([
            'customerPhone' => ['required', 'regex:/^01[3-9][0-9]{8}$/'],
            'customerName' => 'nullable|string|max:150',
            'customerAddress' => 'nullable|string|max:1000',
            'selectCourier' => 'required|numeric|min:0',
        ]);

        if (Cart::count() < 1) {
            return response()->json(['status' => 'error', 'message' => 'Your cart is empty.'], 422);
        }

        $sessionId = session('checkout_session');
        $ipAddress = $request->ip();
        $blockHours = (float) Setting::get('order_blocking_hour');
        $recentOrder = Order::where('session_id', $sessionId)
            ->where('status', '!=', 'Incomplete')->latest()->first();

        if ($blockHours > 0 && $recentOrder && now()->lt($recentOrder->created_at->copy()->addMinutes($blockHours * 60))) {
            return response()->json(['status' => 'blocked', 'message' => 'You already placed an order recently. Please try later.'], 201);
        }
        if (Ip::where('ip_address', $ipAddress)->exists()) {
            return response()->json(['status' => 'blocked', 'message' => 'You Can not place any order at this moment'], 201);
        }

        $user = DB::table('users')->where('status', 'Active')
            ->where('role_id', 3)->inRandomOrder()->first();
        $user = $user ?: User::find(1);
        if (!$user) {
            return response()->json(['status' => 'error', 'message' => 'Order processing is unavailable.'], 422);
        }

        // Only clear the cart AFTER the database transaction commits.
        // Stock check, order rows, customer, and reservation succeed or fail together.
        try {
            $orderId = DB::transaction(function () use ($request, $sessionId, $ipAddress, $user) {
                $cartItems = Cart::content();
                $freeDelivery = false;
                $requestedBuckets = [];
                $cartSizeIds = [];
                $cartSizeStockModes = [];
                $cartVariantIds = [];
                $cartStockUnits = [];
                foreach ($cartItems as $item) {
                    $product = Product::visible()->with(['stockRecord', 'sizes', 'colors', 'variants'])->find($item->id);
                    if (!$product || (int) $product->isStockOut === 1) {
                        throw new \RuntimeException('A product in your cart is no longer available.');
                    }
                    if ((int) $item->qty < 1) {
                        throw new \RuntimeException('Invalid cart quantity.');
                    }
                    $sizeId = $this->resolveCartSizeId($product, $item);
                    if ($product->sizes->isNotEmpty()) {
                        $size = $sizeId ? $product->sizes->firstWhere('id', $sizeId) : null;
                        if (!$size || $size->status !== 'Active') {
                            throw new \RuntimeException('A selected size is no longer available for ' . $product->productName . '.');
                        }
                    }
                    $colorId = $this->resolveCartColorId($product, $item);
                    if ($product->colors->isNotEmpty()) {
                        $color = $colorId ? $product->colors->firstWhere('id', $colorId) : null;
                        if (!$color || $color->status !== 'Active') {
                            throw new \RuntimeException('A selected color is no longer available for ' . $product->productName . '.');
                        }
                    }
                    $bucket = $this->inventoryBucket($product, $sizeId, $colorId);
                    $stockUnits = $this->stockUnitsForCartItem($item);
                    if (!isset($requestedBuckets[$bucket['key']])) {
                        $requestedBuckets[$bucket['key']] = [
                            'product' => $product,
                            'stock' => $bucket['stock'],
                            'quantity' => 0,
                        ];
                    }
                    $requestedBuckets[$bucket['key']]['quantity'] += (int) $item->qty * $stockUnits;
                    $cartSizeIds[$item->rowId] = $sizeId;
                    $cartSizeStockModes[$item->rowId] = $bucket['uses_size_stock'];
                    $cartVariantIds[$item->rowId] = $bucket['type'] === 'variant' ? $bucket['variant_id'] : null;
                    $cartStockUnits[$item->rowId] = $stockUnits;
                    if ((int) $product->isFreeDelivery === 1) {
                        $freeDelivery = true;
                    }
                }

                foreach ($requestedBuckets as $bucket) {
                    if ($bucket['quantity'] > $bucket['stock']) {
                        throw new \RuntimeException('Not enough stock for ' . $bucket['product']->productName . '. Please adjust your cart.');
                    }
                }

                // Draft orders never reserve stock. Delete drafts only inside the transaction.
                $draftOrders = Order::where('session_id', $sessionId)
                    ->where('status', 'Incomplete')->lockForUpdate()->get();
                foreach ($draftOrders as $draft) {
                    OrderProducts::where('order_id', $draft->id)->forceDelete();
                    Customer::where('order_id', $draft->id)->forceDelete();
                    $draft->forceDelete();
                }

                $deliveryCharge = $freeDelivery ? 0 : (float) $request->selectCourier;
                $order = new Order();
                $order->ip_address = $ipAddress;
                $order->invoiceID = $this->uniqueID();
                $order->store_id = 1;
                $order->session_id = $sessionId;
                $order->status = 'Processing';
                $order->deliveryCharge = $deliveryCharge;
                $order->orderDate = date('d-m-Y, h:i A');
                $order->subTotal = (float) Cart::subtotal(2, '.', '') + $deliveryCharge;
                $order->user_id = $user->id;
                $order->save();

                $customer = new Customer();
                $customer->order_id = $order->id;
                $customer->customerName = $request->customerName ?: '-';
                $customer->customerPhone = $request->customerPhone;
                $customer->customerAddress = $request->customerAddress ?: '-';
                $customer->save();

                foreach ($cartItems as $item) {
                    $product = Product::visible()->findOrFail($item->id);
                    $line = new OrderProducts();
                    $line->order_id = $order->id;
                    $line->product_id = $product->id;
                    $line->productCode = $product->productCode;
                    $line->productName = $product->productName;
                    $line->quantity = (int) $item->qty;
                    $line->productPrice = $item->price;
                    $line->colorName = $item->options->colorName ?? null;
                    $line->sizeName = $item->options->sizeName ?? null;
                    $line->size_id = $cartSizeIds[$item->rowId] ?? null;
                    $line->variant_id = $cartVariantIds[$item->rowId] ?? null;
                    $line->size_stock_deducted = (bool) ($cartSizeStockModes[$item->rowId] ?? false);
                    $line->optionName = $item->options->optionName ?? null;
                    $line->stock_units = $cartStockUnits[$item->rowId] ?? 1;
                    $line->save();
                }

                // Stock is reduced only when an order is marked Completed.
                // Do NOT allocate/deduct inventory on checkout submission.

                $notification = new Notification();
                $notification->order_id = $order->id;
                $notification->notificaton = '#SD' . $order->id . ' Order Has Been Created by ' . $user->name;
                $notification->user_id = $user->id;
                $notification->save();

                return $order->id;
            }, 3);
        } catch (\RuntimeException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        }

        Cart::destroy();
        return response()->json([
            'status' => 'success',
            'message' => 'Successfully Placed Order',
            'link' => url('/checkout/order-received/' . $orderId),
        ], 201);
    }

    public function saveOrderInput(Request $request){
        
        $phone = $request->customerPhone;

        // Regex for Bangladeshi numbers: 01XXXXXXXXX (11 digits)
        if (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid Bangladeshi phone number'
            ]); 
        }

        $sessionId = session('checkout_session');
        
        $blockHours = (float) Setting::get('order_blocking_hour');
        
        $order = Order::where('session_id', $sessionId)
            ->where('status', '!=', 'Incomplete')
            ->latest()
            ->first();
        if ($blockHours > 0 && $order) {
            $nextAllowedTime = $order->created_at
                ->copy()
                ->addMinutes($blockHours * 60); // supports decimal hours
        
            if (now()->lt($nextAllowedTime)) {
                return response()->json([
                    'status' => 'blocked',
                    'message' => 'You already placed an order recently. Please try later.'
                ], 201);
            }
        }   
        
        if(Cart::count() <= 0) {
            return response()->json(['status' => 'Your shopping empty']);
        }
        
        $ipAddress = $request->ip();
        
        if(Ip::where('ip_address',$ipAddress)->first()){
            $response['status'] = 'blocked';
            $response['message'] = 'You Can not place any order at this moment';
            
            return response()->json($response, 201);
        }
        $user = DB::table('users')->where([
            ['status', 'like', 'Active'],
            ['role_id', '=', '3']
        ])->inRandomOrder()->first();
        if (!$user) {
            $user = User::find(1);
        }
        
        
        $order = Order::orderBy('id','desc')->where('session_id',$sessionId)->where('status','Incomplete')->first();
        
        if(!$order){
            
            $order = new Order();
            $order->ip_address = $ipAddress;
            $order->invoiceID = $this->uniqueID();
            $order->store_id = 1;
            $order->status = 'Incomplete';
            $order->session_id = $sessionId;
            $order->deliveryCharge = $request->selectCourier;
            $order->orderDate = date('d-m-y, h:i A');
            $order->subTotal = Cart::subtotal('0','','') +$request->selectCourier;
            $order->user_id = $user->id;
            $order->save(); 
        }else{
           
            $order->ip_address = $ipAddress;
            $order->invoiceID = $this->uniqueID();
            $order->store_id = 1;
            $order->status = 'Incomplete';
            $order->session_id = $sessionId;
            $order->deliveryCharge = $request->selectCourier;
            $order->orderDate = date('d-m-y, h:i A');
            $order->subTotal = Cart::subtotal('0','','') +$request->selectCourier;
            $order->user_id = $user->id;
            $order->save(); 
        }
       
        if($order->id){
            $customer = Customer::orderBy('id','desc')->where('session_id',$sessionId)->first();
             
            if(!$customer){
                
                $customer = new Customer();
                $customer->session_id = $sessionId;
                $customer->order_id = $order->id;
                $customer->customerName = $request->customerName??'-';
                $customer->customerPhone = $request->customerPhone;
                $customer->customerAddress = $request->customerAddress??'-';
                $customer->save();
                
                
            }else{
                
                $customer->order_id = $order->id;
                $customer->customerName = $request->customerName??'-';
                $customer->customerPhone = $request->customerPhone;
                $customer->customerAddress = $request->customerAddress??'-';
                $customer->save();
                
            }
          
            OrderProducts::where('order_id', $order->id)->forceDelete();
            foreach(Cart::content() as $item) {
                $orderProducts = new OrderProducts();
                $orderProducts->order_id = $order->id;
                $orderProducts->product_id = $item->model->id;
                $orderProducts->productCode = $item->model->productCode;
                $orderProducts->productName = $item->model->productName;
                $orderProducts->quantity = $item->qty;
                $orderProducts->productPrice = $item->price;
                // Include colorName and sizeName from the cart options
                $orderProducts->colorName = $item->options->colorName ?? null;
                $orderProducts->sizeName = $item->options->sizeName ?? null;
                $orderProducts->size_id = $this->resolveCartSizeId($item->model, $item);
                $colorId = $this->resolveCartColorId($item->model, $item);
                $bucket = $this->inventoryBucket($item->model, $orderProducts->size_id, $colorId);
                $orderProducts->variant_id = $bucket['type'] === 'variant' ? $bucket['variant_id'] : null;
                $orderProducts->size_stock_deducted = $bucket['uses_size_stock'];
                $orderProducts->optionName = $item->options->optionName ?? null;
                $orderProducts->stock_units = $this->stockUnitsForCartItem($item);
                $orderProducts->save();
            }
         
        }
        return response()->json(['status' => 'saved']);
    }

    public function orderRecived($id)
    {
        $order = Order::find($id);
        $customer = Customer::where('order_id',$id)->first();
        $orderProducts = OrderProducts::where('order_id',$id)->get();
        return view('website.thankyou', compact(['order','orderProducts','customer']));

    }
    public function uniqueID()
    {
        $lastOrder = Order::latest('id')->first();
        if ($lastOrder) {
            $orderID = $lastOrder->id + 1;
        } else {
            $orderID = 1;
        }

        return 'BB-' . $orderID;
    }
    public function updateCartOptions(Request $request)
    {
        $isCampaignItem = false;
        if ($request->has('key')) {
            $cartItem = Cart::get($request->key);

            if ($cartItem) {
                $existingOptions = $cartItem->options->toArray();
                $isCampaignItem = array_key_exists('campaignPosition', $existingOptions);
                $colorName = $request->input('colorName', $existingOptions['colorName'] ?? null);
                $colorId = $request->input('colorId', $request->input('color_id', $existingOptions['colorId'] ?? null));
                $sizeName = $existingOptions['sizeName'] ?? null;
                $sizeId = $existingOptions['sizeId'] ?? null;
                $optionName = $request->input('optionName', $existingOptions['optionName'] ?? null);
                $stockUnits = OptionStockQuantity::fromName($optionName);
                $product = null;

                if ($request->has('colorId') || $request->has('color_id') || $request->has('colorName') || $request->has('sizeId') || $request->has('sizeName') || $request->has('optionName')) {
                    $product = Product::with(['sizes', 'colors', 'variants', 'stockRecord'])->findOrFail($cartItem->id);
                }

                if ($request->has('colorId') || $request->has('color_id')) {
                    $color = $product->colors->firstWhere('id', (int) $colorId);
                    if (!$color) {
                        return response()->json(['status' => 'error', 'message' => 'The selected color is unavailable.'], 422);
                    }
                    $colorId = (int) $color->id;
                    $colorName = $color->colorName;
                } elseif ($product && !$colorId && $colorName) {
                    $color = $product->colors->firstWhere('colorName', $colorName);
                    $colorId = $color ? (int) $color->id : null;
                }

                if ($product && ($colorId || $colorName)) {
                    $color = $colorId
                        ? $product->colors->firstWhere('id', (int) $colorId)
                        : $product->colors->firstWhere('colorName', $colorName);
                    if (!$color || $color->status !== 'Active') {
                        return response()->json(['status' => 'error', 'message' => 'The selected color is inactive or unavailable.'], 422);
                    }
                    $colorId = (int) $color->id;
                    $colorName = $color->colorName;
                }

                if ($request->has('sizeId')) {
                    $size = $product->sizes->firstWhere('id', (int) $request->input('sizeId'));
                    if (!$size || $size->status !== 'Active') {
                        return response()->json(['status' => 'error', 'message' => 'The selected size is unavailable.'], 422);
                    }
                    $sizeId = (int) $size->id;
                    $sizeName = $size->sizeName;
                } elseif ($request->has('sizeName')) {
                    $size = $product->sizes->firstWhere('sizeName', $request->input('sizeName'));
                    if (!$size || $size->status !== 'Active') {
                        return response()->json(['status' => 'error', 'message' => 'The selected size is unavailable.'], 422);
                    }
                    $sizeId = (int) $size->id;
                    $sizeName = $size->sizeName;
                }

                if ($product) {
                    $inventory = $this->cartInventory($product, $sizeId, $cartItem->rowId, $colorId);
                    if (((int) $cartItem->qty * $stockUnits) + $inventory['in_cart'] > $inventory['stock']) {
                        return response()->json(['status' => 'error', 'message' => 'Not enough stock for the selected size or option.'], 422);
                    }
                }

                Cart::update($cartItem->rowId, [
                    'options' => array_merge($existingOptions, [
                        'colorName' => $colorName,
                        'colorId' => $colorId,
                        'sizeName' => $sizeName,
                        'sizeId' => $sizeId,
                        'optionName' => $optionName,
                        'stockUnits' => $stockUnits,
                    ])
                ]);
            }
        }

        return $isCampaignItem ? $this->renderCampaignCart() : $this->renderCart();
    }

    /**
     * Add or remove one product from the current campaign selection.
     * Only products assigned to the requested campaign can be selected.
     */
    public function updateCampaignProduct(Request $request)
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        $request->validate([
            'campaign_id' => 'required|integer|exists:campaigns,id',
            'product_id' => 'required|integer|exists:products,id',
            'selected' => 'required|in:0,1',
        ]);

        $campaign = Campaign::with(['products.options', 'products.colors', 'products.sizes', 'products.activeSizes', 'products.variants', 'products.stockRecord', 'product.options', 'product.colors', 'product.sizes', 'product.activeSizes', 'product.variants', 'product.stockRecord'])
            ->findOrFail((int) $request->input('campaign_id'));

        $campaignProducts = $campaign->products;
        if ($campaignProducts->isEmpty() && $campaign->product) {
            $campaignProducts = collect([$campaign->product]);
        }

        $productId = (int) $request->input('product_id');
        $campaignProduct = $campaignProducts->firstWhere('id', $productId);

        if (!$campaignProduct || $campaignProduct->status !== 'Active') {
            return response()->json([
                'status' => 'error',
                'message' => 'The selected product is not part of this campaign.',
            ], 422);
        }

        $selected = (string) $request->input('selected') === '1';
        $existingCartItem = Cart::content()->first(function ($item) use ($productId) {
            return (int) $item->id === $productId;
        });

        if ($selected && !$existingCartItem) {
            $selectedOption = $campaignProduct->options->first();
            $activeColors = $campaignProduct->colors->where('status', 'Active')->values();
            if ($campaignProduct->colors->isNotEmpty() && $activeColors->isEmpty()) {
                return response()->json(['status' => 'error', 'message' => 'No active colors are available for this product.'], 422);
            }
            $selectedColor = $activeColors->first();
            $selectedSize = $campaignProduct->activeSizes->first();
            if ($campaignProduct->sizes->isNotEmpty() && !$selectedSize) {
                return response()->json(['status' => 'error', 'message' => 'No active sizes are available for this product.'], 422);
            }
            $price = $campaignProduct->price();
            $optionName = null;
            $optionId = null;
            $colorName = null;
            $colorId = null;
            $sizeName = null;

            if ($selectedOption) {
                $optionPrice = $selectedOption->pivot->price;
                if ($optionPrice !== null && is_numeric($optionPrice)) {
                    $price = (float) $optionPrice;
                }

                $optionName = $selectedOption->optionName;
                $optionId = $selectedOption->id;
            }

            if ($selectedColor) {
                $colorName = $selectedColor->colorName;
                $colorId = $selectedColor->id;
            }

            if ($selectedSize) {
                $sizeName = $selectedSize->sizeName;
            }

            $stockUnits = OptionStockQuantity::fromName($optionName);
            $inventory = $this->cartInventory($campaignProduct, $selectedSize->id ?? null, null, $selectedColor->id ?? null);
            if ((int) $campaignProduct->isStockOut === 1 || $stockUnits > $inventory['remaining_stock']) {
                return response()->json(['status' => 'error', 'message' => 'This product or selected size does not have enough stock for the selected option.'], 422);
            }

            $campaignPosition = $campaignProducts->search(function ($product) use ($productId) {
                return (int) $product->id === $productId;
            });
            $campaignPosition = $campaignPosition === false ? 1 : $campaignPosition + 1;

            Cart::add([
                'id' => $campaignProduct->id,
                'name' => $campaignProduct->productName,
                'qty' => 1,
                'price' => $price,
                'options' => [
                    'colorName' => $colorName,
                    'colorId' => $colorId,
                    'sizeName' => $sizeName,
                    'sizeId' => $selectedSize->id ?? null,
                    'optionName' => $optionName,
                    'optionId' => $optionId,
                    'stockUnits' => $stockUnits,
                    'campaignPosition' => $campaignPosition,
                ],
            ])->associate(Product::class);
        }

        if (!$selected && $existingCartItem) {
            // Keep at least one product selected so campaign checkout can never
            // be submitted with an empty cart.
            if (Cart::content()->count() <= 1) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'At least one campaign product must remain selected.',
                ], 422);
            }

            Cart::remove($existingCartItem->rowId);
        }

        return response()->json([
            'status' => 'success',
            'selected' => $selected,
            'html' => $this->renderCampaignCart(),
        ]);
    }

    /**
     * Campaign-only quantity update. Kept separate so the existing checkout
     * cart rendering and behavior remain unchanged.
     */
    public function updateCampaignQuantity(Request $request)
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        if ((string) $request->input('key', '') === '' && (string) $request->input('quantity', '') === '0') {
            return $this->renderCampaignCart();
        }
        $data = $request->validate([
            'key' => 'required|string',
            'quantity' => 'required|integer|min:1|max:10',
        ]);
        $item = Cart::get($data['key']);
        if (!$item) {
            return response()->json(['status' => 'error', 'message' => 'Cart item not found.'], 404);
        }
        $product = Product::visible()->with(['stockRecord', 'sizes', 'colors', 'variants'])->find($item->id);
        if (!$product || (int) $product->isStockOut === 1) {
            return response()->json(['status' => 'error', 'message' => 'This product is no longer available.'], 422);
        }
        $sizeId = $this->resolveCartSizeId($product, $item);
        if ($product->sizes->isNotEmpty()) {
            $size = $sizeId ? $product->sizes->firstWhere('id', $sizeId) : null;
            if (!$size || $size->status !== 'Active') {
                return response()->json(['status' => 'error', 'message' => 'The selected size is no longer available.'], 422);
            }
        }
        $colorId = $this->resolveCartColorId($product, $item);
        $inventory = $this->cartInventory($product, $sizeId, $item->rowId, $colorId);
        if (((int) $data['quantity'] * $this->stockUnitsForCartItem($item)) + $inventory['in_cart'] > $inventory['stock']) {
            return response()->json(['status' => 'error', 'message' => 'Not enough stock for the selected size.'], 422);
        }
        Cart::update($item->rowId, (int) $data['quantity']);

        return $this->renderCampaignCart();
    }

    /**
     * Update an option-price selection for one campaign cart item.
     * The selected option must actually belong to that product.
     */
    public function updateCampaignOption(Request $request)
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        $request->validate([
            'key' => 'required|string',
            'option_id' => 'required|integer|exists:options,id',
        ]);

        $cartItem = Cart::get($request->input('key'));
        $product = Product::with(['options', 'sizes', 'colors', 'variants', 'stockRecord'])->findOrFail($cartItem->id);
        $option = $product->options->firstWhere('id', (int) $request->input('option_id'));

        if (!$option) {
            return response()->json([
                'status' => 'error',
                'message' => 'The selected option is not available for this product.',
            ], 422);
        }

        $existingOptions = $cartItem->options->toArray();
        $optionPrice = $option->pivot->price;
        $price = ($optionPrice !== null && is_numeric($optionPrice))
            ? (float) $optionPrice
            : (float) $product->price();

        $stockUnits = OptionStockQuantity::fromName($option->optionName);
        $sizeId = $this->resolveCartSizeId($product, $cartItem);
        $colorId = $this->resolveCartColorId($product, $cartItem);
        $inventory = $this->cartInventory($product, $sizeId, $cartItem->rowId, $colorId);
        if (((int) $cartItem->qty * $stockUnits) + $inventory['in_cart'] > $inventory['stock']) {
            return response()->json(['status' => 'error', 'message' => 'Not enough stock for the selected option.'], 422);
        }

        Cart::update($cartItem->rowId, [
            'price' => $price,
            'options' => array_merge($existingOptions, [
                'optionName' => $option->optionName,
                'optionId' => (int) $option->id,
                'stockUnits' => $stockUnits,
            ]),
        ]);

        return $this->renderCampaignCart();
    }

    /**
     * Update the selected color for one campaign cart item.
     * The color must belong to the product, so a forged color ID cannot be
     * attached to an unrelated campaign product.
     */
    public function updateCampaignColor(Request $request)
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            session_start();
        }

        $request->validate([
            'key' => 'required|string',
            'color_id' => 'required|integer|exists:colors,id',
        ]);

        $cartItem = Cart::get($request->input('key'));

        if (!$cartItem) {
            return response()->json([
                'status' => 'error',
                'message' => 'The campaign cart item could not be found.',
            ], 404);
        }

        $product = Product::with(['colors', 'sizes', 'variants', 'stockRecord'])->findOrFail($cartItem->id);
        $color = $product->colors->firstWhere('id', (int) $request->input('color_id'));

        if (!$color || $color->status !== 'Active') {
            return response()->json([
                'status' => 'error',
                'message' => 'The selected color is inactive or unavailable for this product.',
            ], 422);
        }

        $existingOptions = $cartItem->options->toArray();
        $sizeId = $this->resolveCartSizeId($product, $cartItem);
        $stockUnits = $this->stockUnitsForCartItem($cartItem);
        $inventory = $this->cartInventory($product, $sizeId, $cartItem->rowId, $color->id);
        if ((int) $cartItem->qty * $stockUnits + $inventory['in_cart'] > $inventory['stock']) {
            return response()->json(['status' => 'error', 'message' => 'Not enough stock for the selected color and size.'], 422);
        }

        Cart::update($cartItem->rowId, [
            'options' => array_merge($existingOptions, [
                'colorName' => $color->colorName,
                'colorId' => (int) $color->id,
            ]),
        ]);

        return $this->renderCampaignCart();
    }

    /**
     * Render only the campaign order summary so AJAX changes do not alter
     * the normal checkout page or its existing cart markup.
     */
    protected function renderCampaignCart()
    {
        return view('website.partials.campaign_order_details')->render();
    }


    protected function resolveCartSizeId(Product $product, $item): ?int
    {
        $product->loadMissing('sizes');
        $sizeId = (int) ($item->options->sizeId ?? 0);
        if ($sizeId) {
            return $sizeId;
        }
        $sizeName = $item->options->sizeName ?? null;
        if ($sizeName) {
            $size = $product->sizes->firstWhere('sizeName', $sizeName);
            return $size ? (int) $size->id : null;
        }
        return null;
    }

    protected function resolveCartColorId(Product $product, $item): ?int
    {
        $product->loadMissing('colors');
        $colorId = (int) ($item->options->colorId ?? 0);
        if ($colorId) {
            return $colorId;
        }
        $colorName = $item->options->colorName ?? null;
        if ($colorName) {
            $color = $product->colors->firstWhere('colorName', $colorName);
            return $color ? (int) $color->id : null;
        }
        return null;
    }

    protected function stockUnitsForCartItem($item): int
    {
        return max(1, (int) ($item->options->stockUnits ?? OptionStockQuantity::fromName($item->options->optionName ?? null)));
    }

    protected function maxCartQuantity($item): int
    {
        $sizeId = $this->resolveCartSizeId($item->model, $item);
        $colorId = $this->resolveCartColorId($item->model, $item);
        $inventory = $this->cartInventory($item->model, $sizeId, $item->rowId, $colorId);
        return max(1, min(10, (int) floor($inventory['remaining_stock'] / $this->stockUnitsForCartItem($item))));
    }

    protected function inventoryBucket(Product $product, $sizeId = null, $colorId = null): array
    {
        return $product->inventoryBucket($colorId, $sizeId);
    }

    protected function cartInventory(Product $product, $sizeId = null, $excludeRowId = null, $colorId = null): array
    {
        $bucket = $this->inventoryBucket($product, $sizeId, $colorId);
        $inCart = Cart::content()->filter(function ($line) use ($product, $bucket, $excludeRowId) {
            if ((int) $line->id !== (int) $product->id || ($excludeRowId && $line->rowId === $excludeRowId)) {
                return false;
            }
            $lineSizeId = $this->resolveCartSizeId($product, $line);
            $lineColorId = $this->resolveCartColorId($product, $line);
            return $this->inventoryBucket($product, $lineSizeId, $lineColorId)['key'] === $bucket['key'];
        })->sum(function ($line) {
            return (int) $line->qty * $this->stockUnitsForCartItem($line);
        });

        return array_merge($bucket, [
            'in_cart' => (int) $inCart,
            'remaining_stock' => max(0, $bucket['stock'] - (int) $inCart),
        ]);
    }

    protected function renderCart()
    {
        ob_start(); // Start output buffering
        ?>
        <aside class="card">
            <article class="card-body">
                <header class="mb-4">
                    <h4 class="card-title" style="font-size: 16px;">আপনার অর্ডার (<?php echo Cart::count(); ?> items)</h4>
                </header>
                <div class="row">
                    <div class="table-responsive bg-white">
                        <table class="table border-bottom">
                            <thead>
                                <tr>
                                    <th class="product-image">Image</th>
                                    <th class="product-name">Product</th>
                                    <th class="product-price">Price</th>
                                    <th class="product-quantity">Quantity</th>
                                    <th class="product-total">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (Cart::content() as $item){ ?>
                                    <tr class="cart-item">
                                        <td class="product-image" style="display: flex; flex-direction: row-reverse;">
                                            <a href="#">
                                                <img class="lazyload" src="<?php echo \App\Support\PublicMedia::url('product/thumbnail/' . $item->model->productImage); ?>" style="max-width: 50px">
                                            </a>
                                            <button onclick="removeFromCart('<?php echo $item->rowId; ?>')" class="btn btn-danger btn-sm">
                                                <i class="fa fa-trash"></i>
                                            </button>
                                        </td>
    
                                        <td class="product-name">
                                            <span class="d-block"><?php echo e($item->model->productName); ?></span>
                                            <small class="lk-cart-stock">Stock: <?php $colorId = $this->resolveCartColorId($item->model, $item); $sizeId = $this->resolveCartSizeId($item->model, $item); echo $item->model->isSoldOutForVariant($colorId, $sizeId) ? 0 : $item->model->availableStockForVariant($colorId, $sizeId); ?> pcs</small>
                                            <?php if ($item->options->colorName){ ?>
                                                <small class="text-muted">Color: <?php echo $item->options->colorName; ?>,</small>
                                            <?php } ?>
                                            <?php if ($item->options->sizeName){ ?>
                                                <small class="text-muted">Size: <?php echo $item->options->sizeName; ?>,</small>
                                            <?php } ?>
                                            <?php if($item->options->optionName){ ?>
                                                <small class="text-muted">Option: <?php echo $item->options->optionName; ?></small>
                                            <?php } ?>
    
                                            
                                        </td>
    
                                        <td class="product-price">
                                            <span class="d-block">TK <?php echo number_format((float) $item->price, 2); ?></span>
                                        </td>
    
                                        <td class="product-quantity">
                                            <div class="input-group input-spinner">
                                                <div class="input-group-prepend">
                                                    <button class="btn btn-light btn-number" type="button" data-type="plus" data-field="quantity[<?php echo $item->id; ?>]"> + </button>
                                                </div>
                                                <input type="text" name="quantity[<?php echo $item->id; ?>]" class="form-control input-number" value="<?php echo $item->qty; ?>" min="1" max="<?php echo $this->maxCartQuantity($item); ?>" onchange="updateQuantity('<?php echo $item->rowId; ?>', this)">
                                                <div class="input-group-append">
                                                    <button class="btn btn-light btn-number" type="button" data-type="minus" data-field="quantity[<?php echo $item->id; ?>]"> − </button>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="product-total">
                                            <span>TK <?php echo number_format((float) $item->price * (int) $item->qty, 2); ?></span>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </article>
            <article class="card-body border-top">
                <dl class="row">
                    <dt class="col-sm-8">Subtotal:</dt>
                    <dd class="col-sm-4 text-right"><strong>TK <?php echo Cart::subtotal('2', '.', ''); ?></strong></dd>

                    <?php
                        $rawDelivery = isset($_SESSION['delivery']) ? (float) $_SESSION['delivery'] : 0;
                        $freeShipping = Cart::content()->contains(function ($line) {
                            return $line->model && (int) $line->model->isFreeDelivery === 1;
                        });
                        $chargedDelivery = $freeShipping ? 0 : $rawDelivery;
                    ?>
                    <dt class="col-sm-8">Delivery charge:</dt>
                    <dd class="col-sm-4 text-danger text-right"><strong>TK <?php echo number_format($chargedDelivery, 2); ?></strong></dd>

                    <dt class="col-sm-8">Total:</dt>
                    <dd class="col-sm-4 text-right"><strong class="h5 text-dark">TK <?php echo number_format((float) Cart::subtotal('2', '.', '') + $chargedDelivery, 2); ?></strong></dd>
                </dl>
            </article>
            <script type="text/javascript">
                cartQuantityInitialize();
            </script>
        </aside>
        <?php
        return ob_get_clean(); // Return the buffered content
    }
}

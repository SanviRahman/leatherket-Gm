<?php

namespace App\Http\Controllers\Admin;
use App\Category;
use App\Option;
use App\Color;
use App\Size;
use App\Media;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Intervention\Image\Facades\Image;
use Yajra\Datatables\DataTables;
use App\Http\Controllers\Controller;
use App\Product;
use App\ProductVariant;
use App\Stock;
use App\Store;
use Illuminate\Http\Request;
 use Illuminate\Support\Facades\Storage;



class ProductController extends Controller
{
    
    

    public function index()
    {
        $store = Store::all()->count();
         if($store>0){
             return view('admin.product.index');
        }else{
            return redirect('admin/store');
        }
    }
    public function productOptionPrice($id)
    {
        $product = Product::with('media', 'categories', 'sizes', 'colors','options')->findOrFail($id);
        
        $options = Option::where('status','active')->get();
        
        
        
        return view('admin.product.option', compact('product','options'));
    }
    public function updateOptionPrice(Request $request, $id)
    {
        // Validate the request data
        $validated = $request->validate([
            'proOption' => 'nullable|array',
            'proOption.*' => 'exists:options,id',  // Validate that each option exists in the options table
            'optionPrices' => 'nullable|array',
            'optionPrices.*' => 'numeric|min:0',  // Ensure prices are numeric and greater than or equal to 0
        ]);
    
        // Find the product by its ID
        $product = Product::findOrFail($id);
    
        // Remove all existing options for the product
        $product->options()->detach();
        
        if($validated){
            // Loop through the selected options (proOption) and their corresponding prices (optionPrices)
            foreach ($validated['proOption'] as $optionId) {
                $price = $validated['optionPrices'][$optionId] ?? 0; // Default price is 0 if no price is given
        
                // Attach the option to the product with the specified price
                $product->options()->attach($optionId, ['price' => $price]);
            }
        }
        
    
        // Return a response indicating success
        return redirect()->route('admin.product.option-price', $id)
                         ->with('success', 'Option prices updated successfully!');
    }





    public function store(Request $request)
    {

        $product = new Product();
        $product->productName = $request->productName;
        $product->productSlug = $this->slug($request->productSlug);
        $product->productCode = $request->productCode;
        $product->productDetails = $request->productDetails;
        $product->productRegularPrice = $request->productRegularPrice;
        $product->productSalePrice = $request->productSalePrice;
        $product->MetaTitle = $request->MetaTitle;
        $product->MetaKey = $request->MetaKeywords;
        $product->MetaDescription = $request->MetaDescription;
        $product->productImage = $request->imageID;
        $result = $product->save();
        
        $product->categories()->attach($request->productCategory);
        $product->sizes()->attach($request->productSize);
        $product->colors()->attach($request->productColor);
        
        $product->media()->attach($request->gallery);
        ProductVariant::syncForProduct($product);
        if ($result) {
            $latestStock = new Stock();
            $latestStock->product_id = $product->id;
            $latestStock->purchase = 0;
            $latestStock->stock = 0;
            $latestStock->save();
            $response['status'] = 'success';
            $response['message'] = 'Successfully Add Product';

        } else {
            $response['status'] = 'failed';
            $response['message'] = 'Unsuccessful to Add Product';
        }
        return response()->json($response, 201);
    }

    public function show(Request $request)
    {
        if ($request->ajax()) {
            $products = Product::with('media', 'categories:id,categoryName')->select('id', 'productName', 'ProductSlug', 'productImage', 'status','productCode','productRegularPrice','productSalePrice')->orderBy('id', 'desc');
    
            return DataTables::of($products)
                ->editColumn('productImage', function ($product) {
                    return "<img src='".\App\Support\PublicMedia::url('product/thumbnail/'.$product->productImage)."' class='img-fluid avatar-lg rounded'>";
                })
                ->editColumn('ProductName', function ($product) {
                    return "<a href=".url('product/'.$product->ProductSlug).">".$product->ProductName."</a>";
                })
                ->addColumn('status', function ($product) {
                    if ($product->status == 'Active') {
                        return '<button type="button" class="btn btn-success btn-xs btn-status" data-status="Inactive" name="status" value="'.$product->id.'">Active</button>';
                    } else {
                        return '<button type="button" class="btn btn-warning btn-xs btn-status" data-status="Active" name="status" value="'.$product->id.'">Inactive</button>';
                    }
                })
                ->addColumn('categories', function ($product) {
                    $CategoryName = [];
                    foreach ($product->categories as $category) {
                        array_push($CategoryName, $category->categoryName);
                    }
                    return implode(', ', $CategoryName);
                })
                ->addColumn('action', function ($product) {
                    return
                    "<a href='javascript:void(0);' data-id='".$product->id."' class='action-icon btn-edit'> <i class='fas fa-1x fa-edit'></i></a>
                    <a href='javascript:void(0);' data-id='".$product->id."' class='action-icon btn-delete'> <i class='fas fa-trash-alt'></i></a>";
                })
                ->escapeColumns([])->make();
        }
    
        return view('admin.product.index');
    }
    public function edit($id)
    {
        $product = Product::with('media','categories','sizes','colors')->where('products.id','=',$id)->first();
        return json_encode($product);
    }

    public function update(Request $request, $id)
    {

        $product = Product::find($id);
        $product->productName = $request->productName;
        $product->productSlug = $this->slug($request->productSlug,$id);
        $product->productCode = $request->productCode;
        $product->isFreeDelivery = $request->isFreeDelivery;
        $product->isStockOut = $request->isStockOut;
        $product->productDetails = $request->productDetails;
        $product->productRegularPrice = $request->productRegularPrice;
        $product->productSalePrice = $request->productSalePrice;
        $product->MetaTitle = $request->MetaTitle;
        $product->MetaKey = $request->MetaKeywords;
        $product->MetaDescription = $request->MetaDescription;
        $product->productImage = $request->imageID;
        $result = $product->save();
        $product->categories()->sync($request->productCategory);
        $requestedSizes = (array) $request->input('productSize', []);
        $protectedSizes = DB::table('product_size')->where('product_id', $id)->whereNotNull('stock')->pluck('size_id')->all();
        $historicalSizes = DB::table('order_products')->where('product_id', $id)->whereNotNull('size_id')->pluck('size_id')->all();
        $purchasedSizes = DB::table('purchases')->where('product_id', $id)->where('stock_source', 'size')->whereNotNull('size_id')->pluck('size_id')->all();
        $product->sizes()->sync(array_values(array_unique(array_merge($requestedSizes, $protectedSizes, $historicalSizes, $purchasedSizes))));

        $requestedColors = (array) $request->input('productColor', []);
        $protectedColors = DB::table('product_variants')->where('product_id', $id)->where(function ($query) {
            $query->whereNotNull('stock')
                ->orWhereIn('id', DB::table('purchases')->select('variant_id')->whereNotNull('variant_id'))
                ->orWhereIn('id', DB::table('order_products')->select('variant_id')->whereNotNull('variant_id'));
        })->pluck('color_id')->all();
        $product->colors()->sync(array_values(array_unique(array_merge($requestedColors, $protectedColors))));
        $product->media()->sync($request->gallery);
        ProductVariant::syncForProduct($product);
        if ($result) {
            $response['status'] = 'success';
            $response['message'] = 'Successfully Add Product';

        } else {
            $response['status'] = 'failed';
            $response['message'] = 'Unsuccessful to Add Product';
        }
        return response()->json($response, 201);
    }

    public function destroy($id)
    {
        $result = Product::find($id)->delete();
        if($result){
            $response['status'] = 'success';
            $response['message'] = 'Successfully Delete Product';
        }else{
            $response['status'] = 'failed';
            $response['message'] = 'Unsuccessful to Delete Product';
        }
        return json_encode($response);
    }

    public function image(Request $request)
    {

        $image = $request['productImage'];
        if (isset($image)) {
            if (!Storage::disk('public')->exists('product')) {
                Storage::disk('public')->makeDirectory('product');
            }
            $imageName = uniqid() . '.' . $image->getClientOriginalExtension();
            $result = $request->productImage->move(public_path('product'), $imageName);
            if ($result) {
                $response['status'] = 'success';
                $response['message'] = 'Successful to upload image';
                $response['url'] = $imageName;

            } else {
                $response['status'] = 'failed';
                $response['message'] = 'Unsuccessful to upload Product';
            }

        }else {
            $response['status'] = 'failed';
            $response['message'] = 'Unsuccessful to upload Product';
        }
        return json_encode($response);
    }

    public function status(Request $request)
    {
        $product = Product::find($request['id']);
        $product->status = $request['status'];
        $result = $product->save();
        if($result){
            $response['status'] = 'success';
            $response['message'] = 'Successfully Update Status to '.$request['status'];
        }else{
            $response['status'] = 'failed';
            $response['message'] = 'Unsuccessful to update Status '.$request['status'];
        }
        return json_encode($response);
    }

    public function category(Request $request)
    {
        if(isset($request['q'])){
            $couriers = Category::query()->where('categoryName','like','%'.$request['q'].'%')->get();
        }else{
            $couriers = Category::all();
        }
        $courier = array();
        foreach ($couriers as $item) {
            $courier[] = array(
                "id" => $item['id'],
                "text" => $item['categoryName']
            );
        }
        return json_encode($courier);
    }
    public function option(Request $request)
    {
        if (isset($request['q'])) {
            $options = Option::query()->where('optionName', 'like', '%' . $request['q'] . '%')->get();
        } else {
            $options = Option::all();
        }
        
        $optionList = array();
        foreach ($options as $item) {
            $optionList[] = array(
                "id" => $item['id'],
                "text" => $item['optionName']
            );
        }
        
        return json_encode($optionList);
    }
   public function size(Request $request)
    {
        if (isset($request['q'])) {
            $sizes = Size::ordered()->where('sizeName', 'like', '%' . $request['q'] . '%')->get();
        } else {
            $sizes = Size::ordered()->get();
        }
        
        $sizeList = array();
        foreach ($sizes as $item) {
            $sizeList[] = array(
                "id" => $item['id'],
                "text" => $item['sizeName']
            );
        }
        
        return json_encode($sizeList);
    }

    
    public function color(Request $request)
    {
        if (isset($request['q'])) {
            $colors = Color::query()->where('colorName', 'like', '%' . $request['q'] . '%')->get();
        } else {
            $colors = Color::all();
        }
        
        $colorList = array();
        foreach ($colors as $item) {
            $colorList[] = array(
                "id" => $item['id'],
                "text" => $item['colorName']
            );
        }
        
        return json_encode($colorList);
    }


    public function delete(Request $request)
    {
        if($request->ids){
            foreach ($request->ids as $id) {
                Product::find($id)->delete();
                $response['status'] = 'success';
                $response['message'] = 'Successfully Delete Product';
            }
        }else {
            $response['status'] = 'failed';
            $response['message'] = 'Unsuccessful to Delete Product';
        }
        return response()->json($response, 201);
    }


    public function productSync(Request $request)
    {
        set_time_limit(0);

        if(empty($_REQUEST['url'])) return;

        $syncProducts = json_decode($this->getProducts($_REQUEST['url']));
        $orderCount = 0;
        foreach ($syncProducts as $syncProduct){
            $checkProduct = Product::query()->where('productCode','=',$syncProduct->get_sku)->first();
            if(empty($checkProduct)) {

                $image = $syncProduct->image;
                $full = public_path('product/');
                $thumbnail = public_path('product/thumbnail/');
                if (!is_dir($full)){
                    File::makeDirectory($full,0777,true);
                }
                if (!is_dir($thumbnail)){
                    File::makeDirectory($thumbnail,0777,true);
                }

                $imageName = uniqid() . '.jpg';
                $full = $full.$imageName;
                $thumbnail = $thumbnail.$imageName;


                $img = Image::make(file_get_contents($image))->fit(450, 450)->save($full);
                $img = Image::make(file_get_contents($image))->fit(180, 200)->save($thumbnail);


                $media = new Media();
                $media->name = $imageName;
                $media->url = $imageName;
                $media->save();
                $newProduct = new Product();

                $newProduct->ProductName = htmlspecialchars($syncProduct->get_name);
                $newProduct->productSlug = $this->slug(htmlspecialchars($syncProduct->get_name));
                $newProduct->productCode = $syncProduct->get_sku;
                $newProduct->ProductDetails = $syncProduct->get_description;
                $newProduct->ProductRegularPrice = $syncProduct->get_regular_price;
                $newProduct->ProductSalePrice = $syncProduct->get_sale_price;
                $newProduct->ProductImage = $imageName;
                $newProduct->save();

                foreach ($syncProduct->get_categories as $categories) {
                    $category = Category::query()->where('CategorySlug', '=', $categories->slug)->first();
                    if (!empty($category)) {
                        DB::table('category_product')->insert([
                            'product_id' => $newProduct->id,
                            'category_id' => $category->id
                        ]);

                    } else {
                        $category = new Category();
                        $category->categoryName = $categories->name;
                        $category->categorySlug = $categories->slug;
                        $category->categoryImage = 'default.jpg';
                        $result = $category->save();
                        if ($result) {
                            DB::table('category_product')->insert([
                                'product_id' => $newProduct->id,
                                'category_id' => $category->id,
                            ]);
                        }
                    }
                }
                $orderCount++;

            }
        }
        if($orderCount > 0){
            $response['status'] = 'success';
            $response['products'] = $orderCount;
        }else{
            $response['status'] = 'failed';
            $response['products'] = $orderCount;
        }
        return json_encode($response);
    }

    public function getProducts($url)
    {
        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => $url . "/wp-json/inventory/v1/products/",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
        ));
        return curl_exec($curl);
    }
    protected function slug($slug, $productId = null)
    {
        $originalSlug = $slug;
        $count = 1;
    
        // Check if a product with this slug exists, excluding the current product
        while (Product::where('productSlug', $slug)
            ->where('id', '!=', $productId) // Exclude the current product
            ->exists()) {
            $slug = "{$originalSlug}-{$count}";
            $count++;
        }
    
        return $slug;
    }

    
     public function oldProductSync(Request $request)
    {
        set_time_limit(0);


        $curl = curl_init();
        curl_setopt_array($curl, array(
            CURLOPT_URL => "https://old.bikroybazaar.com/api/product",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => "",
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => "GET",
        ));
        $syncProducts = json_decode(curl_exec($curl));
        $orderCount = 0;
        foreach ($syncProducts as $syncProduct){
            $checkProduct = Product::query()->where('productCode','=',$syncProduct->productSku)->first();
            
            if(empty($checkProduct)) {

                $image = $syncProduct->productImage;
                $full = public_path('product/');
                $thumbnail = public_path('product/thumbnail/');
                if (!is_dir($full)){
                    File::makeDirectory($full,0777,true);
                }
                if (!is_dir($thumbnail)){
                    File::makeDirectory($thumbnail,0777,true);
                }

                $imageName = uniqid() . '.jpg';
                $full = $full.$imageName;
                $thumbnail = $thumbnail.$imageName;

 

                $img = Image::make($this->curl_get_file_contents('https://old.bikroybazaar.com/uploads/'.$image))->fit(450, 450)->save($full);
                $img = Image::make($this->curl_get_file_contents('https://old.bikroybazaar.com/uploads/'.$image))->fit(180, 200)->save($thumbnail);


                $media = new Media();
                $media->name = $imageName;
                $media->url = $imageName;
                $media->save();
                $newProduct = new Product();

                $newProduct->productName = htmlspecialchars($syncProduct->productName);
                $newProduct->productSlug = $this->slug(htmlspecialchars($syncProduct->productName));
                $newProduct->productCode = $syncProduct->productSku;
                $newProduct->productDetails = $syncProduct->productDetails;
                $newProduct->productRegularPrice = $syncProduct->productRegularPrice;
                $newProduct->productSalePrice = $syncProduct->productSalePrice;
                $newProduct->productImage = $imageName;

                $newProduct->save();

                foreach ($syncProduct->categories as $categorie) {
                    $category = Category::query()->where('categorySlug', '=', $categorie->categorySlug)->first();
                    if (!empty($category)) {
                        DB::table('category_product')->insert([
                            'product_id' => $newProduct->id,
                            'category_id' => $category->id
                        ]);

                    } else {
                        $category = new Category();
                        $category->categoryName = $categorie->categoryName;
                        $category->categorySlug = $categorie->categorySlug;
                        $category->categoryImage = 'default.jpg';
                        $result = $category->save();
                        if ($result) {
                            DB::table('category_product')->insert([
                                'product_id' => $newProduct->id,
                                'category_id' => $category->id,
                            ]);
                        }
                    }
                }
                $orderCount++;

            }else{
                echo "</br>".$syncProduct->productSku."</br>";
            }
            
            
            
        }
        if($orderCount > 0){
            $response['status'] = 'success';
            $response['products'] = $orderCount;
        }else{
            $response['status'] = 'failed';
            $response['products'] = $orderCount;
        }
        return json_encode($response);
    }
    
    
        public function curl_get_file_contents($URL)
    {
        $c = curl_init();
        curl_setopt($c, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($c, CURLOPT_URL, $URL);
        $contents = curl_exec($c);
        curl_close($c);

        if ($contents) return $contents;
        else return FALSE;
    }
}

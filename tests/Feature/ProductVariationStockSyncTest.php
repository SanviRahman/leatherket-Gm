<?php

namespace Tests\Feature;

use App\Campaign;
use App\Color;
use App\Order;
use App\OrderProducts;
use App\Product;
use App\ProductVariant;
use App\Purchase;
use App\Role;
use App\Services\OrderStockService;
use App\Size;
use App\Stock;
use App\Supplier;
use App\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ProductVariationStockSyncTest extends TestCase
{
    /** @var User */
    private $admin;

    /** @var User */
    private $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->buildTestSchema();
        $this->runProjectMigrations();

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'Admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Manager', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->admin = User::create([
            'name' => 'Test Admin',
            'email' => 'admin@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->admin->role_id = 1;
        $this->admin->status = 'Active';
        $this->admin->save();

        $this->manager = User::create([
            'name' => 'Test Manager',
            'email' => 'manager@example.com',
            'password' => Hash::make('secret'),
        ]);
        $this->manager->role_id = 2;
        $this->manager->status = 'Active';
        $this->manager->save();
    }

    private function buildTestSchema(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->integer('role_id')->default(3);
            $table->string('status')->default('Active');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('categoryName');
            $table->string('categorySlug');
            $table->string('categoryImage')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('productName');
            $table->string('productCode');
            $table->string('productSlug');
            $table->longText('productDetails');
            $table->string('productRegularPrice')->default('0');
            $table->string('productSalePrice')->default('0');
            $table->string('productImage')->default('default.png');
            $table->string('MetaTitle')->nullable();
            $table->string('MetaKey')->nullable();
            $table->string('MetaDescription')->nullable();
            $table->string('status')->default('Active');
            $table->boolean('isFreeDelivery')->default(false);
            $table->integer('isStockOut')->default(0);
            $table->timestamps();
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->unsignedBigInteger('product_id');
            $table->timestamps();
        });

        Schema::create('media', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
            $table->string('url');
            $table->timestamps();
        });

        Schema::create('media_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('media_id');
            $table->unsignedBigInteger('product_id');
            $table->timestamps();
        });

        Schema::create('colors', function (Blueprint $table) {
            $table->id();
            $table->string('colorName');
            $table->string('colorCode')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('color_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('color_id');
            $table->unsignedBigInteger('product_id');
            $table->timestamps();
        });

        Schema::create('sizes', function (Blueprint $table) {
            $table->id();
            $table->string('sizeName');
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('product_size', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('size_id');
            $table->unsignedInteger('stock')->nullable();
            $table->timestamps();
        });

        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('color_id');
            $table->unsignedBigInteger('size_id')->nullable();
            $table->string('variant_key', 100);
            $table->unsignedInteger('stock')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'variant_key']);
        });

        Schema::create('options', function (Blueprint $table) {
            $table->id();
            $table->string('optionName');
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('option_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('option_id');
            $table->unsignedBigInteger('product_id');
            $table->decimal('price', 10, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->integer('product_id');
            $table->integer('purchase')->default(0);
            $table->integer('stock')->default(0);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('supplierName');
            $table->string('supplierPhone')->nullable();
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('invoiceID');
            $table->date('date');
            $table->integer('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('size_id')->nullable();
            $table->string('stock_source', 20)->default('product');
            $table->integer('supplier_id');
            $table->integer('quantity');
            $table->string('status')->default('Active');
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoiceID')->nullable();
            $table->integer('store_id')->default(1);
            $table->integer('subTotal')->default(0);
            $table->integer('deliveryCharge')->default(0);
            $table->string('orderDate')->nullable();
            $table->integer('user_id')->default(1);
            $table->string('status')->default('Processing');
            $table->boolean('stock_deducted')->default(false);
            $table->string('session_id')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('order_products', function (Blueprint $table) {
            $table->id();
            $table->integer('order_id');
            $table->integer('product_id');
            $table->string('productCode');
            $table->string('productName');
            $table->integer('productPrice');
            $table->string('colorName', 50)->nullable();
            $table->string('sizeName', 50)->nullable();
            $table->integer('size_id')->nullable();
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->boolean('size_stock_deducted')->default(false);
            $table->string('optionName')->nullable();
            $table->unsignedInteger('stock_units')->default(1);
            $table->integer('quantity');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('admin_menus', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('admin_menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('label');
            $table->string('link');
            $table->unsignedBigInteger('parent')->default(0);
            $table->integer('sort')->default(0);
            $table->string('class')->nullable();
            $table->unsignedBigInteger('menu');
            $table->integer('depth')->default(0);
            $table->timestamps();
        });

        Schema::create('shipping_charges', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('charge');
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('banner_title');
            $table->string('video')->nullable();
            $table->string('banner');
            $table->string('slug')->unique();
            $table->text('short_description');
            $table->longText('description');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('phone_number', 30)->nullable();
            $table->string('whatsapp_number', 30)->nullable();
            $table->string('image_one')->nullable();
            $table->string('image_two')->nullable();
            $table->string('image_three')->nullable();
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('campaign_product', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('campaign_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('position')->default(1);
            $table->timestamps();
        });
    }

    private function runProjectMigrations(): void
    {
        require_once database_path('migrations/2026_12_12_091500_add_sort_order_to_product_attribute_pivots.php');
        require_once database_path('migrations/2026_12_12_091600_add_soft_deletes_to_product_variants_table.php');

        (new \AddSortOrderToProductAttributePivots())->up();
        (new \AddSoftDeletesToProductVariantsTable())->up();
    }

    private function createCategory(string $name = 'Wallets'): int
    {
        return DB::table('categories')->insertGetId([
            'categoryName' => $name,
            'categorySlug' => strtolower($name),
            'categoryImage' => 'cat.jpg',
            'status' => 'Active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createColor(string $name, string $code = '#000000'): Color
    {
        $color = new Color();
        $color->colorName = $name;
        $color->colorCode = $code;
        $color->status = 'Active';
        $color->save();

        return $color;
    }

    private function createSize(string $name): Size
    {
        $size = new Size();
        $size->sizeName = $name;
        $size->status = 'Active';
        $size->save();

        return $size;
    }

    private function createProductViaAdmin(array $overrides = []): Product
    {
        $categoryId = $this->createCategory();
        $code = $overrides['productCode'] ?? ('SKU-' . uniqid());
        $slug = $overrides['productSlug'] ?? strtolower($code);

        $payload = array_merge([
            'productName' => 'Leather Wallet',
            'productSlug' => $slug,
            'productCode' => $code,
            'productCategory' => [$categoryId],
            'productSize' => [],
            'productColor' => [],
            'productDetails' => 'Test product details',
            'productRegularPrice' => 1200,
            'productSalePrice' => 950,
            'MetaTitle' => 'Meta',
            'MetaKeywords' => 'meta',
            'MetaDescription' => 'desc',
            'imageID' => 'wallet.jpg',
            'gallery' => [],
        ], $overrides);

        $response = $this->actingAs($this->admin)->post('/admin/product', $payload);
        $response->assertStatus(201);
        $response->assertJson(['status' => 'success']);

        return Product::where('productCode', $code)->firstOrFail();
    }

    private function updateProductViaAdmin(Product $product, array $overrides = []): void
    {
        $categoryId = $product->categories()->pluck('categories.id')->first() ?: $this->createCategory();
        $payload = array_merge([
            'productName' => $product->productName,
            'productSlug' => $product->productSlug,
            'productCode' => $product->productCode,
            'isFreeDelivery' => $product->isFreeDelivery,
            'isStockOut' => $product->isStockOut,
            'productCategory' => [$categoryId],
            'productDetails' => $product->productDetails,
            'productRegularPrice' => $product->productRegularPrice,
            'productSalePrice' => $product->productSalePrice,
            'MetaTitle' => $product->MetaTitle,
            'MetaKeywords' => $product->MetaKey,
            'MetaDescription' => $product->MetaDescription,
            'imageID' => $product->productImage,
            'gallery' => [],
        ], $overrides);

        $response = $this->actingAs($this->admin)->put('/admin/product/' . $product->id, $payload);
        $response->assertStatus(201);
        $response->assertJson(['status' => 'success']);
    }

    public function test_migrations_are_idempotent_and_reversible()
    {
        $pivotMigration = new \AddSortOrderToProductAttributePivots();
        $variantMigration = new \AddSoftDeletesToProductVariantsTable();

        $pivotMigration->up();
        $variantMigration->up();

        $this->assertTrue(Schema::hasColumn('color_product', 'sort_order'));
        $this->assertTrue(Schema::hasColumn('product_size', 'sort_order'));
        $this->assertTrue(Schema::hasColumn('product_variants', 'deleted_at'));
        $this->assertTrue(method_exists($pivotMigration, 'down'));
        $this->assertTrue(method_exists($variantMigration, 'down'));

        if (DB::getDriverName() !== 'sqlite' || class_exists(\Doctrine\DBAL\Driver\PDOSqlite\Driver::class)) {
            $pivotMigration->down();
            $variantMigration->down();

            $this->assertFalse(Schema::hasColumn('color_product', 'sort_order'));
            $this->assertFalse(Schema::hasColumn('product_size', 'sort_order'));
            $this->assertFalse(Schema::hasColumn('product_variants', 'deleted_at'));

            $pivotMigration->up();
            $variantMigration->up();
        }
    }

    public function test_at01_removing_color_synchronizes_stock_management_and_pivot_while_preserving_history()
    {
        $black = $this->createColor('Black', '#000000');
        $white = $this->createColor('White', '#ffffff');
        $red = $this->createColor('Red', '#ff0000');

        $product = $this->createProductViaAdmin([
            'productColor' => [$black->id, $white->id, $red->id],
        ]);

        $blackVariant = $product->variantFor($black->id, null);
        $whiteVariant = $product->variantFor($white->id, null);
        $redVariant = $product->variantFor($red->id, null);

        $blackVariant->stock = 5;
        $blackVariant->save();
        $whiteVariant->stock = 7;
        $whiteVariant->save();
        $redVariant->stock = 3;
        $redVariant->save();

        // Add historical purchase & order referencing Black variant so historical protection is tested too.
        $supplier = new Supplier();
        $supplier->supplierName = 'Leather Supplier';
        $supplier->save();

        Purchase::unguard();
        $purchase = Purchase::create([
            'invoiceID' => 'INV-100',
            'date' => '2026-12-12',
            'product_id' => $product->id,
            'variant_id' => $blackVariant->id,
            'stock_source' => 'variant',
            'supplier_id' => $supplier->id,
            'quantity' => 5,
            'status' => 'Active',
        ]);
        Purchase::reguard();

        $order = new Order();
        $order->invoiceID = 'BB-1';
        $order->status = 'Processing';
        $order->save();

        $orderLine = new OrderProducts();
        $orderLine->order_id = $order->id;
        $orderLine->product_id = $product->id;
        $orderLine->productCode = $product->productCode;
        $orderLine->productName = $product->productName;
        $orderLine->productPrice = 950;
        $orderLine->colorName = 'Black';
        $orderLine->variant_id = $blackVariant->id;
        $orderLine->quantity = 1;
        $orderLine->save();

        $stock = Stock::where('product_id', $product->id)->firstOrFail();

        $editStockBefore = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit');
        $editStockBefore->assertStatus(200);
        $editStockBefore->assertSee('Black');
        $editStockBefore->assertSee('White');
        $editStockBefore->assertSee('Red');

        // Remove Black and keep White + Red.
        $this->updateProductViaAdmin($product, [
            'productColor' => [$white->id, $red->id],
        ]);

        // Reload Stock Management and Product Edit.
        $editStockAfter = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit');
        $editStockAfter->assertStatus(200);
        $editStockAfter->assertDontSee('Black');
        $editStockAfter->assertSee('White');
        $editStockAfter->assertSee('Red');

        $this->assertSame(
            ['White', 'Red'],
            $product->fresh()->colors->pluck('colorName')->all()
        );
        $this->assertDatabaseMissing('color_product', [
            'product_id' => $product->id,
            'color_id' => $black->id,
        ]);

        // Stock overview drops removed Black stock (7 + 3 = 10).
        $this->assertSame(10, $product->fresh()->availableStockTotal());

        // Global Color master record & historical purchase/order remain intact.
        $this->assertDatabaseHas('colors', ['id' => $black->id, 'colorName' => 'Black']);
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id, 'variant_id' => $blackVariant->id]);
        $this->assertDatabaseHas('order_products', ['id' => $orderLine->id, 'variant_id' => $blackVariant->id]);
        $this->assertSame('Black', $purchase->fresh()->variant->color->colorName);
        $this->assertSame('Black', $orderLine->fresh()->variant->color->colorName);
    }

    public function test_at02_removing_all_colors_clears_color_product_and_variants()
    {
        $black = $this->createColor('Black', '#000000');
        $white = $this->createColor('White', '#ffffff');

        $product = $this->createProductViaAdmin([
            'productColor' => [$black->id, $white->id],
        ]);

        $stock = Stock::where('product_id', $product->id)->firstOrFail();
        $stock->stock = 12;
        $stock->save();

        // Simulate Select2 empty submission where productColor key is omitted.
        $this->updateProductViaAdmin($product);

        $this->assertSame(0, DB::table('color_product')->where('product_id', $product->id)->count());
        $this->assertSame(0, ProductVariant::where('product_id', $product->id)->count());
        $this->assertDatabaseHas('colors', ['id' => $black->id]);
        $this->assertDatabaseHas('colors', ['id' => $white->id]);

        $editStock = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit');
        $editStock->assertStatus(200);
        $editStock->assertDontSee('Color-wise Stock');
        $editStock->assertDontSee('Black');
        $editStock->assertDontSee('White');
        $this->assertSame(12, $product->fresh()->availableStockTotal());
    }

    public function test_at03_removing_size_synchronizes_stock_management_and_product_size_for_admin_and_manager()
    {
        $s = $this->createSize('S');
        $m = $this->createSize('M');
        $l = $this->createSize('L');

        $product = $this->createProductViaAdmin([
            'productSize' => [$s->id, $m->id, $l->id],
        ]);

        DB::table('product_size')->where('product_id', $product->id)->where('size_id', $s->id)->update(['stock' => 4]);
        DB::table('product_size')->where('product_id', $product->id)->where('size_id', $m->id)->update(['stock' => 6]);
        DB::table('product_size')->where('product_id', $product->id)->where('size_id', $l->id)->update(['stock' => 8]);

        // Historical order referencing size M.
        $order = new Order();
        $order->invoiceID = 'BB-2';
        $order->status = 'Processing';
        $order->save();

        $orderLine = new OrderProducts();
        $orderLine->order_id = $order->id;
        $orderLine->product_id = $product->id;
        $orderLine->productCode = $product->productCode;
        $orderLine->productName = $product->productName;
        $orderLine->productPrice = 950;
        $orderLine->sizeName = 'M';
        $orderLine->size_id = $m->id;
        $orderLine->size_stock_deducted = true;
        $orderLine->quantity = 1;
        $orderLine->save();

        // Manager updates product removing M.
        $categoryId = $product->categories()->pluck('categories.id')->first();
        $managerUpdate = $this->actingAs($this->manager)->put('/manager/product/' . $product->id, [
            'productName' => $product->productName,
            'productSlug' => $product->productSlug,
            'productCode' => $product->productCode,
            'productCategory' => [$categoryId],
            'productSize' => [$s->id, $l->id],
            'productDetails' => $product->productDetails,
            'productRegularPrice' => $product->productRegularPrice,
            'productSalePrice' => $product->productSalePrice,
            'imageID' => $product->productImage,
            'gallery' => [],
        ]);
        $managerUpdate->assertStatus(201);

        $this->assertDatabaseMissing('product_size', [
            'product_id' => $product->id,
            'size_id' => $m->id,
        ]);
        $this->assertSame(['S', 'L'], $product->fresh()->sizes->pluck('sizeName')->all());
        $this->assertSame(12, $product->fresh()->availableStockTotal());

        $stock = Stock::where('product_id', $product->id)->firstOrFail();
        $editStock = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit');
        $editStock->assertStatus(200);
        $editStock->assertDontSee('size-stock-' . $m->id);
        $editStock->assertSee('size-stock-' . $s->id);
        $editStock->assertSee('size-stock-' . $l->id);
        $this->assertDatabaseHas('sizes', ['id' => $m->id, 'sizeName' => 'M']);
        $this->assertDatabaseHas('order_products', ['id' => $orderLine->id, 'size_id' => $m->id]);
    }

    public function test_at04_and_at05_preserve_admin_color_and_size_order_across_admin_stock_purchase_and_storefront()
    {
        $white = $this->createColor('White', '#ffffff');
        $black = $this->createColor('Black', '#000000');
        $xl = $this->createSize('XL');
        $m = $this->createSize('M');
        $s = $this->createSize('S');

        // White before Black (reverse alphabetical); XL, M, S (reverse apparel order).
        $product = $this->createProductViaAdmin([
            'productColor' => [$white->id, $black->id],
            'productSize' => [$xl->id, $m->id, $s->id],
        ]);
        $stock = Stock::where('product_id', $product->id)->firstOrFail();

        $campaign = Campaign::create([
            'name' => 'Test Campaign',
            'banner_title' => 'Test Banner',
            'banner' => 'banner.jpg',
            'slug' => 'test-campaign',
            'short_description' => 'Short',
            'description' => '<p>Desc</p>',
            'product_id' => $product->id,
            'status' => true,
        ]);
        $campaign->products()->attach($product->id, ['position' => 1]);

        // 1. Product Edit JSON order
        $editJson = $this->actingAs($this->admin)->get('/admin/product/' . $product->id . '/edit');
        $editJson->assertStatus(200);
        $decoded = json_decode($editJson->getContent(), true);
        $this->assertSame(['White', 'Black'], array_column($decoded['colors'], 'colorName'));
        $this->assertSame(['XL', 'M', 'S'], array_column($decoded['sizes'], 'sizeName'));

        // 2. Stock Management matrix order
        $stockHtml = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit')->getContent();
        $this->assertLessThan(strpos($stockHtml, 'Black'), strpos($stockHtml, 'White'));
        $this->assertLessThan(strpos($stockHtml, 'size-stock-' . $m->id), strpos($stockHtml, 'size-stock-' . $xl->id));
        $this->assertLessThan(strpos($stockHtml, 'size-stock-' . $s->id), strpos($stockHtml, 'size-stock-' . $m->id));

        // 3. Purchase variants dropdown order
        $variantsJson = $this->actingAs($this->admin)
            ->get('/admin/purchase/variants?product_id=' . $product->id)
            ->json();
        $variantLabels = array_values(array_map(function ($row) {
            return $row['text'];
        }, array_filter($variantsJson['data'], function ($row) {
            return $row['source'] === 'variant';
        })));
        $this->assertSame([
            'White / XL', 'White / M', 'White / S',
            'Black / XL', 'Black / M', 'Black / S',
        ], $variantLabels);

        // 4. Storefront product page order
        $productHtml = $this->get('/product/' . $product->productSlug)->assertStatus(200)->getContent();
        $this->assertLessThan(strpos($productHtml, 'id="color-' . $black->id . '"'), strpos($productHtml, 'id="color-' . $white->id . '"'));
        $this->assertLessThan(strpos($productHtml, 'id="size-' . $m->id . '"'), strpos($productHtml, 'id="size-' . $xl->id . '"'));
        $this->assertLessThan(strpos($productHtml, 'id="size-' . $s->id . '"'), strpos($productHtml, 'id="size-' . $m->id . '"'));

        // 5. Storefront campaign page order
        $campaignHtml = $this->get('/campaign/' . $campaign->slug)->assertStatus(200)->getContent();
        $this->assertLessThan(strpos($campaignHtml, 'value="' . $black->id . '"'), strpos($campaignHtml, 'value="' . $white->id . '"'));

        // Reorder to Black, White and S, M, XL.
        $this->updateProductViaAdmin($product, [
            'productColor' => [$black->id, $white->id],
            'productSize' => [$s->id, $m->id, $xl->id],
        ]);

        $reloadedEdit = json_decode($this->actingAs($this->admin)->get('/admin/product/' . $product->id . '/edit')->getContent(), true);
        $this->assertSame(['Black', 'White'], array_column($reloadedEdit['colors'], 'colorName'));
        $this->assertSame(['S', 'M', 'XL'], array_column($reloadedEdit['sizes'], 'sizeName'));

        $reloadedStockHtml = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit')->getContent();
        $this->assertLessThan(strpos($reloadedStockHtml, 'White'), strpos($reloadedStockHtml, 'Black'));
        $this->assertLessThan(strpos($reloadedStockHtml, 'size-stock-' . $m->id), strpos($reloadedStockHtml, 'size-stock-' . $s->id));
        $this->assertLessThan(strpos($reloadedStockHtml, 'size-stock-' . $xl->id), strpos($reloadedStockHtml, 'size-stock-' . $m->id));

        $reloadedProductHtml = $this->get('/product/' . $product->productSlug)->assertStatus(200)->getContent();
        $this->assertLessThan(strpos($reloadedProductHtml, 'id="color-' . $white->id . '"'), strpos($reloadedProductHtml, 'id="color-' . $black->id . '"'));
        $this->assertLessThan(strpos($reloadedProductHtml, 'id="size-' . $m->id . '"'), strpos($reloadedProductHtml, 'id="size-' . $s->id . '"'));
        $this->assertLessThan(strpos($reloadedProductHtml, 'id="size-' . $xl->id . '"'), strpos($reloadedProductHtml, 'id="size-' . $m->id . '"'));
    }

    public function test_at06_and_at07_variant_stock_totals_and_distinct_in_stock_and_available_stock()
    {
        $black = $this->createColor('Black', '#000000');
        $white = $this->createColor('White', '#ffffff');
        $m = $this->createSize('M');
        $l = $this->createSize('L');

        $product = $this->createProductViaAdmin([
            'productColor' => [$black->id, $white->id],
            'productSize' => [$m->id, $l->id],
        ]);
        $stock = Stock::where('product_id', $product->id)->firstOrFail();
        // Set shared fallback to 50 to prove it is NOT double-counted when all variants are set.
        $stock->stock = 50;
        $stock->save();

        $v1 = $product->variantFor($black->id, $m->id);
        $v2 = $product->variantFor($black->id, $l->id);
        $v3 = $product->variantFor($white->id, $m->id);
        $v4 = $product->variantFor($white->id, $l->id);

        $response = $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'keep',
            'quantity' => 0,
            'purchase_total' => 20,
            'variant_stock' => [
                $v1->id => 5,
                $v2->id => 5,
                $v3->id => 4,
                $v4->id => 4,
            ],
        ]);
        $response->assertRedirect('/admin/stock/' . $stock->id . '/edit');
        $response->assertSessionHas('success');

        $adminOverview = $this->actingAs($this->admin)->get('/admin/stock/show')->json();
        $this->assertSame(20, (int) $adminOverview['data'][0]['purchase']);
        $this->assertSame(18, (int) $adminOverview['data'][0]['stock']);

        $managerOverview = $this->actingAs($this->manager)->get('/manager/stock/show')->json();
        $this->assertSame(20, (int) $managerOverview['data'][0]['purchase']);
        $this->assertSame(18, (int) $managerOverview['data'][0]['stock']);

        $editPage = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit');
        $editPage->assertStatus(200);
        $editPage->assertSee('id="available-stock-total">18<', false);

        // If two variants leave stock blank and share fallback stock = 50, shared stock is counted once (4+4+50 = 58).
        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'keep',
            'quantity' => 0,
            'purchase_total' => 20,
            'variant_stock' => [
                $v1->id => null,
                $v2->id => null,
                $v3->id => 4,
                $v4->id => 4,
            ],
        ])->assertSessionHas('success');

        $this->assertSame(58, $product->fresh()->availableStockTotal());
    }

    public function test_at08_and_at09_additional_stock_label_and_add_subtract_set_modes()
    {
        $product = $this->createProductViaAdmin();
        $stock = Stock::where('product_id', $product->id)->firstOrFail();
        $stock->stock = 30;
        $stock->purchase = 35;
        $stock->save();

        $editPage = $this->actingAs($this->admin)->get('/admin/stock/' . $stock->id . '/edit');
        $editPage->assertStatus(200);
        $editPage->assertSee('Additional Stock');

        // AT-08: 30 + 2 = 32
        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'add',
            'quantity' => 2,
            'purchase_total' => 35,
        ])->assertSessionHas('success');

        $this->assertSame(32, (int) $stock->fresh()->stock);
        $this->assertSame(35, (int) $stock->fresh()->purchase);
        $this->assertSame(32, $product->fresh()->availableStockTotal());

        // AT-09: Subtract 5 => 27
        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'subtract',
            'quantity' => 5,
            'purchase_total' => 35,
        ])->assertSessionHas('success');
        $this->assertSame(27, $product->fresh()->availableStockTotal());

        // AT-09: Set => 40
        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'set',
            'quantity' => 40,
            'purchase_total' => 35,
        ])->assertSessionHas('success');
        $this->assertSame(40, $product->fresh()->availableStockTotal());

        // Keep mode does not change stock even if quantity is non-zero.
        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'keep',
            'quantity' => 99,
            'purchase_total' => 35,
        ])->assertSessionHas('success');
        $this->assertSame(40, $product->fresh()->availableStockTotal());

        // Subtract below zero fails safely.
        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'subtract',
            'quantity' => 50,
            'purchase_total' => 35,
        ])->assertSessionHas('error');
        $this->assertSame(40, $product->fresh()->availableStockTotal());
    }

    public function test_shared_stock_adjustment_warns_when_all_variants_have_explicit_stock()
    {
        $black = $this->createColor('Black', '#000000');
        $white = $this->createColor('White', '#ffffff');

        $product = $this->createProductViaAdmin([
            'productColor' => [$black->id, $white->id],
        ]);
        $stock = Stock::where('product_id', $product->id)->firstOrFail();

        $vBlack = $product->variantFor($black->id, null);
        $vWhite = $product->variantFor($white->id, null);

        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'keep',
            'quantity' => 0,
            'purchase_total' => 30,
            'variant_stock' => [
                $vBlack->id => 15,
                $vWhite->id => 15,
            ],
        ])->assertSessionHas('success');

        $response = $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'add',
            'quantity' => 2,
            'purchase_total' => 30,
            'variant_stock' => [
                $vBlack->id => 15,
                $vWhite->id => 15,
            ],
        ]);
        $response->assertSessionHas('error');
        $this->assertSame(30, $product->fresh()->availableStockTotal());
    }

    public function test_at10_product_without_color_or_size_uses_shared_stock_only()
    {
        $product = $this->createProductViaAdmin();
        $stock = Stock::where('product_id', $product->id)->firstOrFail();

        $this->assertSame(0, DB::table('color_product')->where('product_id', $product->id)->count());
        $this->assertSame(0, DB::table('product_size')->where('product_id', $product->id)->count());
        $this->assertSame(0, ProductVariant::where('product_id', $product->id)->count());

        $this->actingAs($this->admin)->put('/admin/stock/' . $stock->id, [
            'operation' => 'set',
            'quantity' => 15,
            'purchase_total' => 15,
        ])->assertSessionHas('success');

        $this->assertSame(15, $product->fresh()->availableStockTotal());
        $productHtml = $this->get('/product/' . $product->productSlug)->assertStatus(200)->getContent();
        $this->assertStringContainsString('Available stock: 15 pcs', $productHtml);
    }

    public function test_at11_product_active_inactive_listing_order_is_preserved()
    {
        $first = $this->createProductViaAdmin(['productName' => 'First Bag', 'productCode' => 'BAG-1']);
        $second = $this->createProductViaAdmin(['productName' => 'Second Bag', 'productCode' => 'BAG-2']);

        $this->actingAs($this->admin)->post('/admin/product/status', [
            'id' => $second->id,
            'status' => 'Inactive',
        ])->assertStatus(200);

        $list = $this->actingAs($this->admin)
            ->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
            ->get('/admin/product/show')
            ->json();

        $ids = array_map(function ($row) {
            return (int) $row['id'];
        }, $list['data']);
        $this->assertSame([$second->id, $first->id], $ids);
    }

    public function test_canceling_completed_order_after_variant_removal_releases_gracefully_without_crashing()
    {
        $black = $this->createColor('Black', '#000000');
        $white = $this->createColor('White', '#ffffff');

        $product = $this->createProductViaAdmin([
            'productColor' => [$black->id, $white->id],
        ]);
        $blackVariant = $product->variantFor($black->id, null);
        $blackVariant->stock = 10;
        $blackVariant->save();

        $order = new Order();
        $order->invoiceID = 'BB-99';
        $order->status = 'Processing';
        $order->stock_deducted = false;
        $order->save();

        $line = new OrderProducts();
        $line->order_id = $order->id;
        $line->product_id = $product->id;
        $line->productCode = $product->productCode;
        $line->productName = $product->productName;
        $line->productPrice = 950;
        $line->colorName = 'Black';
        $line->variant_id = $blackVariant->id;
        $line->quantity = 2;
        $line->save();

        $service = app(OrderStockService::class);
        DB::transaction(function () use ($service, $order) {
            $service->onStatusChange($order, 'Completed');
        });
        $this->assertSame(8, (int) $blackVariant->fresh()->stock);

        // Remove Black from product; variant is archived via soft delete.
        $this->updateProductViaAdmin($product, [
            'productColor' => [$white->id],
        ]);
        $this->assertSoftDeleted('product_variants', ['id' => $blackVariant->id]);

        // Canceling old order restores stock on the archived variant without error.
        DB::transaction(function () use ($service, $order) {
            $service->onStatusChange($order->fresh(), 'Canceled');
        });
        $this->assertFalse((bool) $order->fresh()->stock_deducted);
        $this->assertSame(10, (int) ProductVariant::withTrashed()->findOrFail($blackVariant->id)->stock);
    }

    public function test_removing_and_readding_variation_respects_new_order_and_preserves_kept_size_stock()
    {
        $white = $this->createColor('White', '#ffffff');
        $black = $this->createColor('Black', '#000000');
        $xl = $this->createSize('XL');
        $m = $this->createSize('M');

        $product = $this->createProductViaAdmin([
            'productColor' => [$white->id, $black->id],
            'productSize' => [$xl->id, $m->id],
        ]);
        DB::table('product_size')->where('product_id', $product->id)->where('size_id', $m->id)->update(['stock' => 12]);

        // Remove White and XL first.
        $this->updateProductViaAdmin($product, [
            'productColor' => [$black->id],
            'productSize' => [$m->id],
        ]);
        $this->assertSame(['Black'], $product->fresh()->colors->pluck('colorName')->all());
        $this->assertSame(['M'], $product->fresh()->sizes->pluck('sizeName')->all());

        // Re-add White after Black and XL after M; kept size M must retain stock=12.
        $this->updateProductViaAdmin($product, [
            'productColor' => [$black->id, $white->id],
            'productSize' => [$m->id, $xl->id],
        ]);

        $fresh = $product->fresh();
        $this->assertSame(['Black', 'White'], $fresh->colors->pluck('colorName')->all());
        $this->assertSame(['M', 'XL'], $fresh->sizes->pluck('sizeName')->all());
        $this->assertSame(12, (int) $fresh->sizes->firstWhere('id', $m->id)->pivot->stock);
    }

    public function test_purchase_sale_and_return_lifecycle_keeps_in_stock_and_available_stock_accurate()
    {
        $black = $this->createColor('Black', '#000000');
        $m = $this->createSize('M');

        $product = $this->createProductViaAdmin([
            'productColor' => [$black->id],
            'productSize' => [$m->id],
        ]);
        $variant = $product->variantFor($black->id, $m->id);
        $stock = Stock::where('product_id', $product->id)->firstOrFail();

        $supplier = new Supplier();
        $supplier->supplierName = 'Main Supplier';
        $supplier->save();

        // Record purchase of 20 units into Black / M variant.
        $this->actingAs($this->admin)->post('/admin/purchase', [
            'date' => '2026-12-12',
            'invoiceID' => 'PUR-20',
            'productID' => $product->id,
            'supplierID' => $supplier->id,
            'stockSource' => 'variant',
            'stockItemID' => $variant->id,
            'quantity' => 20,
        ])->assertJson(['status' => 'success']);

        $this->assertSame(20, (int) $stock->fresh()->purchase);
        $this->assertSame(20, $product->fresh()->availableStockTotal());

        // Complete an order for 2 units -> Available drops to 18, In a Stock stays 20.
        $order = new Order();
        $order->invoiceID = 'BB-200';
        $order->status = 'Processing';
        $order->stock_deducted = false;
        $order->save();

        $line = new OrderProducts();
        $line->order_id = $order->id;
        $line->product_id = $product->id;
        $line->productCode = $product->productCode;
        $line->productName = $product->productName;
        $line->productPrice = 950;
        $line->colorName = 'Black';
        $line->sizeName = 'M';
        $line->size_id = $m->id;
        $line->variant_id = $variant->id;
        $line->quantity = 2;
        $line->save();

        $service = app(OrderStockService::class);
        DB::transaction(function () use ($service, $order) {
            $service->onStatusChange($order, 'Completed');
        });

        $this->assertSame(20, (int) $stock->fresh()->purchase);
        $this->assertSame(18, $product->fresh()->availableStockTotal());

        $overview = $this->actingAs($this->admin)->get('/admin/stock/show')->json();
        $this->assertSame(20, (int) $overview['data'][0]['purchase']);
        $this->assertSame(18, (int) $overview['data'][0]['stock']);

        // Return order -> Available restores to 20, In a Stock remains 20.
        DB::transaction(function () use ($service, $order) {
            $service->onStatusChange($order->fresh(), 'Return');
        });
        $this->assertSame(20, (int) $stock->fresh()->purchase);
        $this->assertSame(20, $product->fresh()->availableStockTotal());
    }

    public function test_manager_create_and_campaign_cart_add_preserve_color_and_size_order()
    {
        $white = $this->createColor('White', '#ffffff');
        $black = $this->createColor('Black', '#000000');
        $l = $this->createSize('L');
        $s = $this->createSize('S');
        $categoryId = $this->createCategory('Belts');

        $this->actingAs($this->manager)->post('/manager/product', [
            'productName' => 'Leather Belt',
            'productSlug' => 'leather-belt',
            'productCode' => 'BELT-01',
            'productCategory' => [$categoryId],
            'productColor' => [$white->id, $black->id],
            'productSize' => [$l->id, $s->id],
            'productDetails' => 'Belt details',
            'productRegularPrice' => 800,
            'productSalePrice' => 650,
            'imageID' => 'belt.jpg',
            'gallery' => [],
        ])->assertStatus(201)->assertJson(['status' => 'success']);

        $belt = Product::where('productCode', 'BELT-01')->firstOrFail();
        $this->assertSame(['White', 'Black'], $belt->colors->pluck('colorName')->all());
        $this->assertSame(['L', 'S'], $belt->sizes->pluck('sizeName')->all());

        $stock = Stock::where('product_id', $belt->id)->firstOrFail();
        $stock->stock = 10;
        $stock->save();

        $primary = $this->createProductViaAdmin(['productCode' => 'PRIMARY-01', 'productSlug' => 'primary-01']);
        $primaryStock = Stock::where('product_id', $primary->id)->firstOrFail();
        $primaryStock->stock = 5;
        $primaryStock->save();

        $campaign = Campaign::create([
            'name' => 'Belt Campaign',
            'banner_title' => 'Belt Banner',
            'banner' => 'banner.jpg',
            'slug' => 'belt-campaign',
            'short_description' => 'Short',
            'description' => '<p>Desc</p>',
            'product_id' => $primary->id,
            'status' => true,
        ]);
        $campaign->products()->attach($primary->id, ['position' => 1]);
        $campaign->products()->attach($belt->id, ['position' => 2]);

        $this->get('/campaign/' . $campaign->slug)->assertStatus(200);
        $addResponse = $this->post('/campaign-cart/product', [
            'campaign_id' => $campaign->id,
            'product_id' => $belt->id,
            'selected' => 1,
        ])->assertStatus(200)->json();

        $html = $addResponse['html'];
        $this->assertLessThan(strpos($html, 'value="' . $black->id . '"'), strpos($html, 'value="' . $white->id . '"'));
        $this->assertLessThan(strpos($html, 'value="' . $s->id . '"'), strpos($html, 'value="' . $l->id . '"'));
    }
}

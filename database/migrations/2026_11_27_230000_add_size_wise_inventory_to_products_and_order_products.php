<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddSizeWiseInventoryToProductsAndOrderProducts extends Migration
{
    public function up()
    {
        if (Schema::hasTable('product_size') && !Schema::hasColumn('product_size', 'stock')) {
            Schema::table('product_size', function (Blueprint $table) {
                $table->unsignedInteger('stock')->nullable();
            });
        }

        if (Schema::hasTable('order_products')) {
            if (!Schema::hasColumn('order_products', 'size_id')) {
                Schema::table('order_products', function (Blueprint $table) {
                    $table->integer('size_id')->nullable();
                });
            }

            if (!Schema::hasColumn('order_products', 'size_stock_deducted')) {
                Schema::table('order_products', function (Blueprint $table) {
                    $table->boolean('size_stock_deducted')->default(false);
                });
            }

            if (Schema::hasTable('product_size') && Schema::hasTable('sizes') && Schema::hasColumn('order_products', 'sizeName')) {
                DB::table('order_products')
                    ->join('product_size', 'product_size.product_id', '=', 'order_products.product_id')
                    ->join('sizes', 'sizes.id', '=', 'product_size.size_id')
                    ->whereNull('order_products.size_id')
                    ->whereColumn('order_products.sizeName', 'sizes.sizeName')
                    ->update(['order_products.size_id' => DB::raw('sizes.id')]);
            }
        }
    }

    public function down()
    {
    }
}

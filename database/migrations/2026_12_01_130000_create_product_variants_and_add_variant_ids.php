<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateProductVariantsAndAddVariantIds extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('product_variants')) {
            Schema::create('product_variants', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('color_id');
                $table->unsignedBigInteger('size_id')->nullable();
                $table->string('variant_key', 100);
                $table->unsignedInteger('stock')->nullable();
                $table->timestamps();
                $table->unique(['product_id', 'variant_key'], 'product_variants_product_key_unique');
                $table->index(['product_id', 'color_id', 'size_id'], 'product_variants_lookup_idx');
            });
        }

        if (Schema::hasTable('order_products') && !Schema::hasColumn('order_products', 'variant_id')) {
            Schema::table('order_products', function (Blueprint $table) {
                $table->unsignedBigInteger('variant_id')->nullable()->after('size_id');
                $table->index('variant_id', 'order_products_variant_id_idx');
            });
        }

        if (Schema::hasTable('purchases')) {
            if (!Schema::hasColumn('purchases', 'variant_id')) {
                Schema::table('purchases', function (Blueprint $table) {
                    $table->unsignedBigInteger('variant_id')->nullable()->after('product_id');
                    $table->index('variant_id', 'purchases_variant_id_idx');
                });
            }

            if (!Schema::hasColumn('purchases', 'size_id')) {
                Schema::table('purchases', function (Blueprint $table) {
                    $table->unsignedBigInteger('size_id')->nullable()->after('variant_id');
                    $table->index('size_id', 'purchases_size_id_idx');
                });
            }

            if (!Schema::hasColumn('purchases', 'stock_source')) {
                Schema::table('purchases', function (Blueprint $table) {
                    $table->string('stock_source', 20)->default('product')->after('size_id');
                });
            }

            DB::table('purchases')->whereNotNull('variant_id')->update(['stock_source' => 'variant']);
            DB::table('purchases')->whereNull('variant_id')->whereNotNull('size_id')->update(['stock_source' => 'size']);
        }

        if (Schema::hasTable('color_product') && Schema::hasTable('product_size')) {
            DB::statement("INSERT INTO product_variants (product_id, color_id, size_id, variant_key, stock, created_at, updated_at)
                SELECT DISTINCT cp.product_id, cp.color_id, ps.size_id,
                    CONCAT('color:', cp.color_id, ':size:', COALESCE(CAST(ps.size_id AS CHAR), 'none')),
                    NULL, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                FROM color_product cp
                LEFT JOIN product_size ps ON ps.product_id = cp.product_id
                WHERE NOT EXISTS (
                    SELECT 1 FROM product_variants pv
                    WHERE pv.product_id = cp.product_id
                    AND pv.variant_key = CONCAT('color:', cp.color_id, ':size:', COALESCE(CAST(ps.size_id AS CHAR), 'none'))
                )");
        }
    }

    public function down()
    {
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSortOrderToProductAttributePivots extends Migration
{
    public function up()
    {
        if (Schema::hasTable('color_product') && !Schema::hasColumn('color_product', 'sort_order')) {
            Schema::table('color_product', function (Blueprint $table) {
                $table->unsignedInteger('sort_order')->nullable()->after('color_id');
            });
        }

        if (Schema::hasTable('product_size') && !Schema::hasColumn('product_size', 'sort_order')) {
            Schema::table('product_size', function (Blueprint $table) {
                $table->unsignedInteger('sort_order')->nullable()->after('size_id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('color_product') && Schema::hasColumn('color_product', 'sort_order')) {
            Schema::table('color_product', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }

        if (Schema::hasTable('product_size') && Schema::hasColumn('product_size', 'sort_order')) {
            Schema::table('product_size', function (Blueprint $table) {
                $table->dropColumn('sort_order');
            });
        }
    }
}

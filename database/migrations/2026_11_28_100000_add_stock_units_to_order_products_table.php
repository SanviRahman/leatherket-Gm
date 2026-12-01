<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddStockUnitsToOrderProductsTable extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('order_products') || Schema::hasColumn('order_products', 'stock_units')) {
            return;
        }

        Schema::table('order_products', function (Blueprint $table) {
            $table->unsignedInteger('stock_units')->default(1);
        });

        if (!Schema::hasColumn('orders', 'stock_deducted')) {
            return;
        }

        $items = DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.stock_deducted', false)
            ->whereNotNull('order_products.optionName')
            ->select('order_products.id', 'order_products.optionName')
            ->get();

        foreach ($items as $item) {
            $name = strtr((string) $item->optionName, [
                '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
                '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
            ]);

            if (preg_match('/^\s*(\d+)\s*(?:pics?|pcs?|pieces?|পিস|পিচ)/iu', $name, $matches)) {
                DB::table('order_products')->where('id', $item->id)->update([
                    'stock_units' => max(1, (int) $matches[1]),
                ]);
            }
        }
    }

    public function down()
    {
        if (Schema::hasColumn('order_products', 'stock_units')) {
            Schema::table('order_products', function (Blueprint $table) {
                $table->dropColumn('stock_units');
            });
        }
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIndex1Coupons extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->index(['status', 'purchase_date', 'store_pay_price'], 'coupons_dash_sales_index');
            $table->index(['created_at'], 'coupons_dash_created_index');
            $table->index(['status', 'expire_end_date'], 'coupons_dash_expire_index');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropIndex('coupons_dash_sales_index');
            $table->dropIndex('coupons_dash_created_index');
            $table->dropIndex('coupons_dash_expire_index');
        });
    }
}

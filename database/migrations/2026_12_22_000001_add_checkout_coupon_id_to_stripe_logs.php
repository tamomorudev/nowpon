<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCheckoutCouponIdToStripeLogs extends Migration
{
    public function up()
    {
        Schema::table('stripe_logs', function (Blueprint $table) {
            // 決済中の行だけ枠を確保する。確定・取消後はNULLに戻し、過去のログは残す。
            $table->unsignedBigInteger('checkout_coupon_id')->nullable()->unique();
        });
    }

    public function down()
    {
        Schema::table('stripe_logs', function (Blueprint $table) {
            $table->dropUnique(['checkout_coupon_id']);
            $table->dropColumn('checkout_coupon_id');
        });
    }
}

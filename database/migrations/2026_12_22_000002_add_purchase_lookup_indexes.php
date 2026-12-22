<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPurchaseLookupIndexes extends Migration
{
    public function up()
    {
        Schema::table('stripe_logs', function (Blueprint $table) {
            // 同じ決済に購入と返金のログが残るため、決済IDの重複は許可する。
            $table->index('payment_intent_id');
        });

        Schema::table('purchase_coupons', function (Blueprint $table) {
            // 購入完了画面と返金時の決済照合に使う。
            $table->index('payment_id');
            // 枠ごとの購入状況と会員ごとの履歴は、それぞれキャンセルの有無でも絞り込む。
            $table->index(['coupon_id', 'cancel_flg']);
            $table->index(['purchase_user_id', 'cancel_flg']);
        });
    }

    public function down()
    {
        // 今回の検索用索引だけを外し、決済中の枠を保護する一意制約は残す。
        Schema::table('purchase_coupons', function (Blueprint $table) {
            $table->dropIndex(['purchase_user_id', 'cancel_flg']);
            $table->dropIndex(['coupon_id', 'cancel_flg']);
            $table->dropIndex(['payment_id']);
        });

        Schema::table('stripe_logs', function (Blueprint $table) {
            $table->dropIndex(['payment_intent_id']);
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddZipcodeAndStationLookupIndexes extends Migration
{
    public function up()
    {
        Schema::table('zipcodes', function (Blueprint $table) {
            // クーポン詳細とマイエリアで、郵便番号と市区町村の両方向から検索する。
            $table->index('zipcode');
            $table->index(['prefecture', 'city']);
        });

        Schema::table('stations', function (Blueprint $table) {
            // 全国・都道府県別の路線一覧と、選択した路線の駅一覧に使う。
            $table->index(['line', 'name']);
            $table->index(['prefecture', 'line']);
        });
    }

    public function down()
    {
        Schema::table('stations', function (Blueprint $table) {
            $table->dropIndex(['prefecture', 'line']);
            $table->dropIndex(['line', 'name']);
        });

        Schema::table('zipcodes', function (Blueprint $table) {
            $table->dropIndex(['prefecture', 'city']);
            $table->dropIndex(['zipcode']);
        });
    }
}

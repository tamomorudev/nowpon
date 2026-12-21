<?php

namespace App\Http\Controllers;

use App\Models\Coupons;
use App\Models\Information;
use App\Models\SpecialFutures;

class TopController extends Controller
{
    public function index()
    {
        $date = now()->toDateTimeString();

        // 購入受付中のクーポンから、新着と来店日時の近い枠をそれぞれ選ぶ。
        $available = Coupons::forListing($date);
        $new_coupons = (clone $available)->inDisplayOrder($date)
            ->limit(6)
            ->get();
        $upcoming_coupons = $available->inDisplayOrder($date, true)
            ->limit(4)
            ->get();

        //特集
        $special_futures = SpecialFutures::publishedAt($date)->get(['id', 'name', 'outline', 'image']);

        // お知らせ…最新3件
        $information = Information::select('name', 'start_date')
            ->where('delete_flg', 0)            // 削除されていない
            ->where('start_date', '<=', $date)  // 公開開始日時が過去
            ->where('end_date', '>=', $date)    // 公開終了日時が未来
            ->orderBy('start_date', 'DESC')     // 新しい順
            ->limit(3)
            ->get();

        return view('index', compact('new_coupons', 'upcoming_coupons', 'special_futures', 'information'));
    }
}

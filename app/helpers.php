<?php

// CSS・JavaScript・固定画像の更新日時をURLに付け、差し替え時にキャッシュを更新する。
if (!function_exists('versionedAsset')) {
    function versionedAsset(string $path): string
    {
        return asset($path).'?v='.filemtime(public_path($path));
    }
}

// クーポン・店舗・特集の画像は、未登録や削除済みなら各画面の代替表示に切り替える。
if (!function_exists('publicImageUrl')) {
    function publicImageUrl(?string $path): ?string
    {
        $image = 'assets/images/'.$path;
        return $path && is_file(public_path($image)) ? asset($image) : null;
    }
}

//クーポンステータス
if (!function_exists('couponStatus')) {
    function couponStatus($coupon)
    {
        if ($coupon->delete_flg == 1) {
            return '削除済み';
        } else if ($coupon->status == 1) {
            return '購入済み';
        } else if ($coupon->status == 2) {
            return 'キャンセル';
        } else if ($coupon->expire_start_date <= date('Y-m-d H:i:s') && $coupon->expire_end_date >= date('Y-m-d H:i:s')) {
            return '掲載中';
        } else if ($coupon->expire_start_date > date('Y-m-d H:i:s')) {
            return '掲載予定';
        } else if ($coupon->expire_end_date < date('Y-m-d H:i:s')) {
            return '終了';
        }
        return 'unknown';
    }
}

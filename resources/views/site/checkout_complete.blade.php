<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/purchase-flow.css') }}">
    <title>購入完了 | ナウポン</title>
</head>
<body>
@include('layouts.header')
<div class="container">
    <div class="cart-section cart-section--center container">
        <p class="checkout-complete-title">
            注文が確定しました。<br>
            ご購入ありがとうございます。
        </p>
        <p class="checkout-complete-note">
            確認メールが送信されます
        </p>

        <hr class="checkout-divider" />

        <p class="checkout-complete-shop">
            @if ($storeWebsite = $coupon->store_website)
                <a href="{{ $storeWebsite }}" target="_blank" rel="noopener noreferrer" class="checkout-complete-shop-link">{{ $coupon->store_name }}</a><br>
            @else
                {{ $coupon->store_name }}<br>
            @endif
            @if ($coupon->station)
                {{ $coupon->line }} {{ $coupon->station_access }}<br>
            @endif
            @if ($coupon->station_2)
                {{ $coupon->line_2 }} {{ $coupon->second_station_access }}<br>
            @endif
            @if (!empty($coupon->google_map_embed_url))
                <a href="{{ $coupon->google_map_embed_url }}" target="_blank" rel="noopener noreferrer">Google マップを開く</a><br>
            @endif
            @if (!empty($coupon->phone_number))
                TEL：{{$coupon->phone_number}}<br>
            @endif
        </p>

        <p class="checkout-complete-reservation">
            予約日時:{{ $coupon->cource_start }}〜<br>
            コース名：{{ $coupon->coupon_name }}
        </p>

        <div class="checkout-action">
            <a href="{{ route('purchaseHistory') }}" class="checkout-history-link">購入履歴へ</a>
        </div>
    </div>
</div>
@include('layouts.footer')
</body>
</html>

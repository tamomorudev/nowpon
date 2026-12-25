@php
    $cancelled = (bool) $order->cancel_flg;
    $title = $cancelled ? 'キャンセル完了' : '購入完了';
    $start = $order->use_at;
@endphp
<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/purchase-flow.css') }}">
    <title>{{ $title }} | ナウポン</title>
</head>
<body>
@include('layouts.header')
<main class="container order-receipt">
    <header class="receipt-heading">
        <svg width="54" height="54" viewBox="0 0 54 54" aria-hidden="true">
            <circle cx="27" cy="27" r="27" fill="currentColor"/>
            <path d="m16 27 7 7 15-15" stroke="white" fill="none" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
        </svg>
        <h1>{{ $cancelled ? 'キャンセルが完了しました' : 'クーポンの購入が完了しました' }}</h1>
        <p>注文番号　{{ $order->purchase_code }}</p>
    </header>

    <section class="receipt-body" aria-labelledby="receipt-name">
        <div class="checkout-course">
            <h2 id="receipt-name">{{ $order->coupon_name }} @if ($duration = $order->duration_label)<small>{{ $duration }}</small>@endif</h2>
            <p>
                @if (!$cancelled && ($storeWebsite = $order->store_website))
                    <a href="{{ $storeWebsite }}" target="_blank" rel="noopener noreferrer">{{ $order->store_name }}</a>
                @else
                    {{ $order->store_name }}
                @endif
            </p>
        </div>
        <dl class="order-lines">
            <div>
                <dt>{{ $cancelled ? '利用予定日時' : '利用日時' }}</dt>
                <dd>
                    @if ($start)
                        <time datetime="{{ $start->toIso8601String() }}">{{ $start->locale('ja')->isoFormat('YYYY年M月D日(ddd)') }} <strong>{{ $start->format('H:i') }}</strong></time>
                    @else
                        日時未指定
                    @endif
                </dd>
            </div>
            @if ($cancelled)
                <div class="order-highlight"><dt>返金額</dt><dd>{{ number_format($order->payment_amount) }}円</dd></div>
            @else
                <div><dt>お支払い済みの予約料</dt><dd>{{ number_format($order->payment_amount) }}円</dd></div>
                <div class="order-highlight"><dt>来店時のお支払い</dt><dd>{{ number_format($order->on_site_price) }}円</dd></div>
            @endif
        </dl>

        @if (!$cancelled && ($order->station || $order->station_2 || $order->phone_number || $order->google_map_embed_url))
            <div class="receipt-shop">
                <h2>店舗情報</h2>
                @if ($order->station)
                    <p>{{ $order->line }} {{ $order->station_access }}</p>
                @endif
                @if ($order->station_2)
                    <p>{{ $order->line_2 }} {{ $order->second_station_access }}</p>
                @endif
                @if ($order->phone_number)
                    <p>電話番号　<a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone_number) }}">{{ $order->phone_number }}</a></p>
                @endif
                @if ($order->google_map_embed_url)
                    <details>
                        <summary>Google マップで見る</summary>
                        <iframe class="location-map" src="{{ $order->google_map_embed_url }}" title="{{ $order->store_name }}の地図"
                            loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    </details>
                @endif
            </div>
        @endif
    </section>
    @if ($cancelled)
        <p class="receipt-note">カードのご利用明細に返金が反映されるまで、時間がかかる場合があります。</p>
    @endif
    <a href="{{ route('purchaseHistory', $cancelled ? ['tab' => 'past'] : []) }}" class="site-button site-button--primary order-action">
        {{ $cancelled ? '購入履歴に戻る' : '購入履歴を見る' }}
    </a>
</main>
@include('layouts.footer')
</body>
</html>

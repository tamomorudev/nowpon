<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/purchase-flow.css') }}">
    <title>お支払い | ナウポン</title>

    @if ($stripeKey)
        <script src="https://js.stripe.com/v3/"></script>
        <script src="{{ versionedAsset('js/site/checkout.js') }}" defer></script>
    @endif
</head>
<body>
@include('layouts.header')
<main class="container checkout-page">
    @php
        $start = $coupon->use_at;
        $cutoff = \App\Services\ReservationRefundService::cancellationDeadline($start);
        $fee = $coupon->reservation_fee;
    @endphp
    <header class="checkout-heading">
        <h1>購入内容の確認</h1>
        <a href="{{ route('coupondetail', array_merge($filters, ['cid' => $coupon->coupon_code])) }}">クーポン詳細に戻る</a>
    </header>

    <div class="checkout-grid">
        <section class="checkout-order" aria-labelledby="order-coupon-name">
            @if ($photo = $coupon->photo)
                <img class="checkout-photo" src="{{ $photo }}" alt="">
            @endif
            <div class="checkout-course">
                <h2 id="order-coupon-name">{{ $coupon->coupon_name }} @if ($duration = $coupon->duration_label)<small>{{ $duration }}</small>@endif</h2>
                <p>{{ $coupon->store_name }}</p>
            </div>
            <dl class="order-lines checkout-dates">
                <div>
                    <dt>利用日時</dt>
                    <dd>
                        @if ($start)
                            <time datetime="{{ $start->toIso8601String() }}">{{ $start->locale('ja')->isoFormat('YYYY年M月D日(ddd)') }} <strong>{{ $start->format('H:i') }}</strong></time>
                        @else
                            日時未指定
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>キャンセル期限</dt>
                    <dd>
                        @if ($cutoff && $cutoff->isFuture())
                            <time datetime="{{ $cutoff->toIso8601String() }}">{{ $cutoff->locale('ja')->isoFormat('M月D日(ddd) HH:mm') }}まで</time>
                        @else
                            キャンセル不可
                        @endif
                    </dd>
                </div>
            </dl>
        </section>

        <section class="checkout-payment" id="checkoutPayment" aria-label="お支払い"
            @if ($stripeKey)
                data-stripe-key="{{ $stripeKey }}" data-charge-url="{{ route('checkout.charge') }}"
                data-csrf-token="{{ csrf_token() }}" data-coupon-code="{{ $coupon->coupon_code }}"
                data-slot="{{ $coupon->id.'@'.$coupon->cource_start }}"
            @endif
            data-fee="{{ $fee }}" data-total="{{ $coupon->customer_total }}">
            <dl class="order-lines checkout-amounts">
                <div><dt>利用総額</dt><dd>{{ number_format($coupon->customer_total) }}円</dd></div>
                <div class="order-highlight">
                    <dt>購入時の予約料<small>今回のカード決済額</small></dt>
                    <dd>{{ number_format($fee) }}円</dd>
                </div>
                <div><dt>来店時のサービス料金</dt><dd>{{ number_format($coupon->on_site_price) }}円</dd></div>
            </dl>

            <h2 class="checkout-card-label">
                <svg viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="2" y="4.5" width="20" height="15" rx="2.5"/><path d="M2 9h20M6 15h4"/></svg>
                クレジットカード情報
            </h2>
            @if ($stripeKey)
                <div id="card-element"></div>
                <div id="card-errors" role="alert">@if(request('3ds_error'))本人認証（3Dセキュア）に失敗しました。もう一度お試しください。@endif</div>
            @else
                <p class="checkout-unavailable" role="status">{{ \App\Services\CouponCheckoutService::CARD_UNAVAILABLE }}</p>
            @endif

            <p class="checkout-note">
                購入を確定すると、当サイトの<a href="{{ route('terms') }}" target="_blank" rel="noopener noreferrer">利用規約</a>、<a href="{{ route('privacypolicy') }}" target="_blank" rel="noopener noreferrer">プライバシーポリシー</a>および販売条件に同意したことになります。購入前にクーポン詳細と上記の金額をご確認ください。
            </p>
            <details class="checkout-note">
                <summary>カード発行会社への情報提供について</summary>
                <p>カードをご利用の場合、お客様のご注文に関する情報を不正検出・防止のためカード発行会社に提供します。発行会社が外国に所在する場合には、当該外国への情報提供となる場合があります。</p>
                <p>ナウポンでは発行会社をあらかじめ特定することが困難なため、発行会社およびその所在国についてはお客様ご自身でご確認ください。所在国が外国である場合の各国の個人情報保護制度については、個人情報保護委員会による情報提供をご参照ください。</p>
            </details>
            <button id="pay-button" type="button" class="site-button site-button--primary order-action" disabled>
                {{ number_format($fee) }}円を支払い購入する
            </button>
            <p id="pay-loading" role="status" hidden>決済処理中です。そのままでしばらくお待ちください。</p>
        </section>
    </div>
</main>
@include('layouts.footer')
</body>
</html>

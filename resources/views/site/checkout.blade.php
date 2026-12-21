<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/purchase-flow.css') }}">
    <title>お支払い | ナウポン</title>

    <script src="https://js.stripe.com/v3/"></script>
    <script src="{{ versionedAsset('js/site/checkout.js') }}" defer></script>
</head>
<body>
@include('layouts.header')
<main class="container checkout-page">
    <a class="checkout-back" href="{{ route('coupondetail', array_merge($filters, ['cid' => $coupon->coupon_code])) }}">← クーポン詳細に戻る</a>
    <h1>購入内容の確認</h1>
    <article class="checkout-order" aria-labelledby="order-coupon-name">
        <h2 id="order-coupon-name">{{ $coupon->coupon_name }} @if ($duration = $coupon->duration_label)<small>{{ $duration }}</small>@endif</h2>
        <p>{{ $coupon->store_name }}
            @if ($start = $coupon->use_at)
                <time datetime="{{ $start->toIso8601String() }}">{{ $start->format('Y年n月j日 H:i') }}</time>
            @endif
        </p>
        <dl class="checkout-amounts">
            <div><dt>利用総額</dt><dd>{{ number_format($coupon->customer_total) }}円</dd></div>
            <div><dt>購入時の予約料<small>クレジットカードでのお支払い</small></dt><dd>{{ number_format($coupon->reservation_fee) }}円</dd></div>
            <div><dt>来店時のサービス料金<small>店舗でのお支払い</small></dt><dd>{{ number_format($coupon->on_site_price) }}円</dd></div>
        </dl>
    </article>
    <div class="checkout-payment" id="checkoutPayment" data-stripe-key="{{ config('services.stripe.key') }}" data-charge-url="{{ route('checkout.charge') }}" data-csrf-token="{{ csrf_token() }}" data-coupon-code="{{ $coupon->coupon_code }}">
        <div class="checkout-card-box">
            <p class="checkout-card-label">カード情報を入力してください</p>
            <div id="card-element"></div>
            <div id="card-errors" aria-live="polite"></div>
            @if(request('3ds_error'))
                <div class="checkout-error-message" role="alert">
                    3Dセキュア認証に失敗しました。もう一度お試しください。
                </div>
            @endif
        </div>

        <p class="checkout-note">
            「注文を確定する」ボタンを押してご注文いただくことで、お客様は当サイトの各種規約、プライバシー規約および当サイト上の販売条件に同意の上、商品をご注文されたことになります。価格については必ず商品ページおよびこちらをご確認ください。カードをご利用の場合、お客様のご注文に関する情報を、不正検出・防止のため、カード発行会社（「発行会社」）に提供します。発行会社が外国に所在する場合には、当該外国への情報提供となる場合があります。
        </p>

        <p class="checkout-note">
            nowponにおいては、発行会社をあらかじめ特定することが困難であるため、発行会社及びその所在国についてはお客様ご自身においてご確認ください。所在国が外国である場合における各国の個人情報保護制度に関する制度の参考情報については、個人情報保護委員会による情報提供をご参照ください。
        </p>

        <div class="checkout-action">
            <button id="pay-button" type="button" class="checkout-pay-button">
                注文を確定する
            </button>
        </div>

        <div id="pay-loading" class="checkout-loading" role="status" hidden>決済処理中です。そのままでしばらくお待ちください。</div>
    </div>
</main>
@include('layouts.footer')

</body>
</html>

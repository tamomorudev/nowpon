<!DOCTYPE html>
<html lang="ja">
<head>
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/purchase-history.css') }}">
    <script src="{{ versionedAsset('js/site/purchase-history.js') }}" defer></script>

    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>購入履歴 | ナウポン</title>
</head>
<body>
@include('layouts.header')
<div class="container">

    <div class="purchase-history-section">

        <!-- モーダルここから -->
        <div class="cancel-modal-overlay" id="cancelModal" aria-hidden="true">
            <div class="cancel-modal" role="dialog" aria-modal="true" aria-labelledby="cancelModalTitle">
                <button type="button" class="cancel-modal-close" id="closeCancelModal" aria-label="閉じる">×</button>

                <h2 class="cancel-modal-title" id="cancelModalTitle">購入をキャンセル</h2>

                <div class="cancel-modal-top">
                    <div class="cancel-info-box">
                        <p>注文日:　　<span class="modal-pdate"></span></p>
                        <p>注文番号:　<span class="modal-code"></span></p>
                        <p>店舗支払金額:　<span class="modal-storeprice"></span>円</p>
                        <p>予約料:　<span class="modal-serviceprice"></span>円</p>
                        <p>注文合計　<span class="modal-totalprice"></span>円</p>
                    </div>

                    <div class="cancel-info-box">
                        <p>お支払い情報</p>
                        <p>支払い方法</p>
                        <p>クレジットカード</p>
                        <p>一括払い</p>
                    </div>

                    <div class="cancel-info-box">
                        <p>領収書/明細書</p>
                        <p>商品: <span class="modal-genre"></span></p>
                        <p>予約料:<span class="modal-serviceprice"></span>円</p>
                        <p class="cancel-info-total">合計:<span class="modal-serviceprice"></span>円</p>
                    </div>
                </div>
                <div class="cancel-item-box">
                    <div class="cancel-item-image-wrap" id="cancelModalImage"></div>

                    <div class="cancel-item-content">
                        <div class="cancel-item-meta">
                            <div class="cancel-item-right">
                                <p>購入日　<span class="modal-pdate"></span></p>
                                <p>利用日　<span class="modal-udate"></span></p>
                                <p class="cancel-item-name"><span class="modal-storename"></span></p>
                                <p class="cancel-item-tel">☎<span class="modal-tel"></span></p>
                                <p class="cancel-item-address"><span class="modal-address"></span></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="cancel-modal-bottom">
                    <p id="cancelMessage" class="purchase-cancel-message"></p>
                    <form method="POST" action="{{ route('purchase.cancel') }}">
                        @csrf
                        <input type="hidden" name="purchase_code" class="modal-hidden-code" value="">

                        <select name="cancel_reason" class="cancel-reason-select">
                            <option value="" selected>キャンセルの理由</option>
                            @foreach(config('commons.cancel_reasons') as $r_key => $cancel_reason)
                                <option value="{{ $r_key }}"
                                    {{ old('cancel_reason') == $r_key ? 'selected' : '' }}>
                                    {{ $cancel_reason }}
                                </option>
                            @endforeach
                        </select>

                        <button type="submit" class="cancel-submit-button">キャンセルする</button>
                    </form>
                </div>
            </div>
        </div>
        <!-- モーダルここまで -->


        <div class="purchase-history-head">
            <h1 class="purchase-history-title">購入履歴</h1>
            <p class="purchase-history-count">過去20件</p>
        </div>

        @if (count($purchase_coupons) > 0)
            <div class="purchase-history-grid">
                @php
                    $now = now();
                @endphp
                @foreach($purchase_coupons as $purchase_coupon)
                    @php
                        $photo = $purchase_coupon->photo;
                        $start = $purchase_coupon->use_at ?? $now;
                        $purchaseDate = \Carbon\Carbon::parse($purchase_coupon->purchase_date)->format('Y年n月j日');
                        // 来店時料金には割引の有無を反映し、予約料には実際に決済した額を使う。
                        $storePrice = $purchase_coupon->on_site_price;
                        $reservationFee = $purchase_coupon->payment_amount;

                        if ($now->greaterThanOrEqualTo($start)) {
                            $date_pat = 2;
                        } elseif ($now->greaterThanOrEqualTo($start->copy()->subHour())) {
                            $date_pat = 1;
                        } else {
                            $date_pat = 0;
                        }
                    @endphp
                    <button type="button" class="purchase-card js-open-cancel-modal"
                        data-pdate="{{ $purchaseDate }}"
                        data-udate="{{ $start->format('Y年n月j日 G時i分～') }}"
                        data-code="{{ $purchase_coupon->purchase_code }}"
                        data-storeprice="{{ $storePrice }}"
                        data-serviceprice="{{ $reservationFee }}"
                        data-totalprice="{{ $storePrice + $reservationFee }}"
                        data-genre="{{ config('commons.genre')[$purchase_coupon->genre] }}"
                        data-storename="{{ $purchase_coupon->store_name }}"
                        data-tel="{{ $purchase_coupon->phone_number }}"
                        data-pat="{{ $date_pat }}"
                        data-address="{{ $purchase_coupon->address1 }} {{ $purchase_coupon->address2 }} {{ $purchase_coupon->address3 }}">
                        <div class="purchase-card-image-wrap">
                            @if ($photo)
                                <img src="{{ $photo }}" alt="クーポン画像" class="purchase-card-image">
                            @endif
                        </div>
                        <div class="purchase-card-body">
                            <p class="purchase-card-title">{{ $purchaseDate }} {{ config('commons.genre')[$purchase_coupon->genre] }}ー{{ $purchase_coupon->store_name }}</p>
                            <p class="purchase-card-access">{{ $purchase_coupon->station_access }}</p>
                        </div>
                    </button>
                @endforeach
            </div>
            <nav class="purchase-pager" id="purchasePager" aria-label="ページ切り替え"></nav>
        @else
            <h2>直近の購入履歴はありません</h2>
        @endif
    </div>
</div>
@include('layouts.footer')
</body>
</html>

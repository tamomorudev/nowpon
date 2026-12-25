<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>購入履歴 | ナウポン</title>
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/purchase-history.css') }}">
    <script src="{{ versionedAsset('js/site/purchase-history.js') }}" defer></script>
</head>
<body>
@include('layouts.header')
<main class="container purchase-history">
    <h1>購入履歴</h1>
    @if ($errors->has('refund_pending'))
        <p class="history-notice" role="status">{{ $errors->first('refund_pending') }}</p>
    @elseif ($errors->any())
        <p class="history-error" role="alert">{{ $errors->first() }}</p>
    @endif

    @php
        $labels = ['upcoming' => '利用予定', 'past' => '過去の購入履歴'];
        $active = $periods['past']->isNotEmpty() && ($periods['upcoming']->isEmpty() || request('tab') === 'past')
            ? 'past' : 'upcoming';
    @endphp
    <div class="history-tabs" role="tablist" aria-label="購入履歴の表示切り替え">
        @foreach ($periods as $key => $items)
            <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="{{ $key }}"
                aria-selected="{{ $key === $active ? 'true' : 'false' }}" tabindex="{{ $key === $active ? 0 : -1 }}">
                {{ $labels[$key] }} <span>{{ $items->total() }}</span>
            </button>
        @endforeach
    </div>

    @foreach ($periods as $key => $items)
        @php
            $isUpcoming = $key === 'upcoming';
        @endphp
        <section id="{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}" @if ($key !== $active) hidden @endif>
            <div class="purchase-cards">
                @forelse ($items as $coupon)
                    @php
                        $state = $states[$coupon->purchase_id];
                        $start = $state['start'];
                        $cancelled = $state['cancelled'];
                        $purchaseDate = $coupon->purchase_date
                            ? \Carbon\Carbon::parse($coupon->purchase_date)->format('Y年n月j日 H:i') : '未登録';
                        $genre = config('commons.genre')[$coupon->genre] ?? '';
                        $prefecture = config('commons.prefectures')[$coupon->address1] ?? $coupon->address1;
                        // 予約料にはクーポンの現在の設定額ではなく、購入時の決済額を使う。
                        $storePrice = $cancelled ? 0 : $coupon->on_site_price;
                        $fee = $coupon->payment_amount;
                    @endphp
                    <button type="button" class="purchase-card" aria-haspopup="dialog" aria-controls="purchaseDetail"
                        data-purchase-id="{{ $coupon->purchase_id }}" data-code="{{ $coupon->purchase_code }}"
                        data-pdate="{{ $purchaseDate }}"
                        data-cancelled="{{ (int) $cancelled }}" data-refunded="{{ (int) $state['refunded'] }}"
                        data-cdate="{{ $coupon->cancel_date ? \Carbon\Carbon::parse($coupon->cancel_date)->format('Y年n月j日 H:i') : '未登録' }}"
                        data-udate="{{ $start ? $start->locale('ja')->isoFormat('YYYY年M月D日（ddd）') : '未設定' }}"
                        data-hour="{{ $start ? $start->format('H:i') : '' }}"
                        data-storeprice="{{ $storePrice }}" data-serviceprice="{{ $fee }}" data-totalprice="{{ $storePrice + $fee }}"
                        data-genre="{{ $genre ?: ($coupon->coupon_name ?: 'クーポン') }}" data-tel="{{ $coupon->phone_number }}"
                        data-address="{{ $prefecture }}{{ $coupon->address2 }}{{ $coupon->address3 }}"
                        data-access="{{ trim($coupon->line.' '.$coupon->station_access) }}"
                        data-map="{{ $coupon->google_map_embed_url }}" data-message="{{ $state['message'] }}"
                        data-can-cancel="{{ (int) $state['canCancel'] }}">
                        <span class="purchase-photo">
                            @if ($photo = $coupon->photo)
                                <img src="{{ $photo }}" alt="" loading="lazy">
                            @else
                                {{ $cancelled ? '画像なし' : '画像準備中' }}
                            @endif
                        </span>
                        <span class="purchase-time">
                            @if ($start)
                                @if (!$state['status'] && $start->isSameDay($now))<span class="today">本日</span>@endif
                                <span>{{ $start->format('n月j日') }}<small>（{{ $start->isoFormat('ddd') }}）</small></span>
                                <strong>{{ $start->format('H:i') }}</strong>
                            @else
                                {{ $cancelled ? '注文番号 '.$coupon->purchase_code : '利用日時未設定' }}
                            @endif
                            @if ($state['status'])
                                <span class="booking-status{{ !$cancelled && !$state['pending'] ? ' is-warning' : '' }}">{{ $state['status'] }}</span>
                            @endif
                        </span>
                        <span class="purchase-info">
                            <strong>{{ $coupon->coupon_name ?: ($genre ?: 'クーポン') }}@if ($duration = $coupon->duration_label)<small>{{ $duration }}</small>@endif</strong>
                            <span>{{ $coupon->store_name }}</span>
                            @if ($coupon->station_access)
                                <span class="purchase-station">
                                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M19.3 10c0 5.1-7.3 11.2-7.3 11.2S4.7 15.1 4.7 10a7.3 7.3 0 1 1 14.6 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                                    {{ $coupon->station_access }}
                                </span>
                            @endif
                        </span>
                        <span class="purchase-bill">
                            <span>
                                @if ($state['label'])
                                    <span class="refund-status{{ $cancelled || !$state['pending'] ? ' is-warning' : '' }}">{{ $state['label'] }}</span>
                                @endif
                                @if ($cancelled)
                                    <span class="fee-label">{{ $state['refunded'] ? '返金済みの予約料' : '購入時の予約料' }}</span>
                                @else
                                    {{ $isUpcoming ? '来店時のお支払い' : '来店時の料金' }}
                                @endif
                                <strong>{{ number_format($cancelled ? $fee : $storePrice) }}<small>円</small></strong>
                            </span>
                            <span class="site-button">詳細を見る<svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></span>
                        </span>
                    </button>
                @empty
                    <p class="history-empty">{{ $isUpcoming ? '利用予定のクーポンはありません。' : '過去の購入履歴はありません。' }}</p>
                @endforelse
            </div>
            @if ($items->hasPages())
                @php
                    $first = max(1, min($items->currentPage() - 2, $items->lastPage() - 4));
                @endphp
                <nav class="purchase-pager" aria-label="{{ $labels[$key] }}のページ切り替え">
                    @if ($items->onFirstPage())
                        <span aria-disabled="true">‹</span>
                    @else
                        <a href="{{ $items->previousPageUrl() }}" aria-label="前のページ">‹</a>
                    @endif
                    @foreach ($items->getUrlRange($first, min($first + 4, $items->lastPage())) as $page => $url)
                        @if ($page === $items->currentPage())
                            <span aria-current="page">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="{{ $page }}ページ目">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($items->hasMorePages())
                        <a href="{{ $items->nextPageUrl() }}" aria-label="次のページ">›</a>
                    @else
                        <span aria-disabled="true">›</span>
                    @endif
                </nav>
            @endif
        </section>
    @endforeach

    {{-- 全注文で詳細画面を共有する。明細書の合計は購入時に決済した予約料のみ。 --}}
    <dialog id="purchaseDetail" aria-labelledby="detailTitle">
        <div class="detail-heading">
            <h2 id="detailTitle">購入内容の詳細</h2>
            <button type="button" class="detail-close" aria-label="閉じる" autofocus>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 5 14 14M5 19 19 5"/></svg>
            </button>
        </div>
        <div class="detail-body">
            <div class="detail-date">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7.5 3v4m9-4v4M3 10h18"/></svg>
                <span class="date-label">利用日</span><span data-field="udate"></span><strong data-field="hour"></strong>
            </div>
            <div class="detail-summary"></div>
            <section class="detail-payment">
                <h3>お支払い情報</h3>
                <dl>
                    <div class="detail-due" data-active-only><dt>店舗支払金額</dt><dd><span data-field="storeprice"></span>円</dd></div>
                    <div data-active-only><dt>予約料 <small>購入時に支払い済み</small></dt><dd><span data-field="serviceprice"></span>円</dd></div>
                    <div class="detail-total" data-active-only><dt>注文合計（利用総額）</dt><dd><span data-field="totalprice"></span>円</dd></div>
                    <div class="detail-due" data-cancelled-only><dt class="refund-amount-label"></dt><dd><span data-field="serviceprice"></span>円</dd></div>
                    <div data-cancelled-only><dt>キャンセル日時</dt><dd data-field="cdate"></dd></div>
                    <div class="detail-method"><dt>支払い方法</dt><dd>クレジットカード・<span>一括払い</span></dd></div>
                </dl>
                <p class="cancel-message" data-field="message"></p>
            </section>
            <section class="detail-store">
                <h3>店舗情報</h3>
                <p data-field="access"></p>
                <p data-field="address"></p>
                <p>電話番号　<span data-field="tel"></span></p>
                <details class="detail-map">
                    <summary>Google マップで見る</summary>
                </details>
            </section>
            <dl class="detail-order">
                <div><dt>注文日（購入日）</dt><dd data-field="pdate"></dd></div>
                <div><dt>注文番号</dt><dd data-field="code"></dd></div>
            </dl>
            <section class="detail-receipt">
                <h3>領収書／明細書</h3>
                <dl>
                    <div><dt>商品</dt><dd data-field="genre"></dd></div>
                    <div><dt>予約料</dt><dd><span data-field="serviceprice"></span>円</dd></div>
                    <div class="receipt-refund"><dt>返金額</dt><dd>−<span data-field="serviceprice"></span>円</dd></div>
                    <div><dt class="receipt-label">合計</dt><dd><span data-field="balance"></span>円</dd></div>
                </dl>
            </section>
            <details class="purchase-cancel">
                <summary>購入をキャンセルする</summary>
                <form method="POST" action="{{ route('purchase.cancel') }}">
                    @csrf
                    <input type="hidden" name="purchase_id">
                    <input type="hidden" name="purchase_code">
                    <label for="cancelReason">キャンセルの理由</label>
                    <select name="cancel_reason" id="cancelReason" required>
                        <option value="">選択してください</option>
                        @foreach (config('commons.cancel_reasons') as $key => $reason)
                            <option value="{{ $key }}">{{ $reason }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="site-button cancel-check">キャンセル内容を確認する</button>
                    <div class="cancel-confirm" hidden>
                        <strong>この購入をキャンセルしますか？</strong>
                        <p><span data-field="udate"></span> <span data-field="hour"></span>　注文番号 <span data-field="code"></span></p>
                        <p>返金対象の予約料　<strong data-field="serviceprice"></strong>円</p>
                        <button type="button" class="site-button cancel-back">戻る</button>
                        <button type="submit" class="site-button site-button--primary">キャンセルする</button>
                    </div>
                </form>
            </details>
        </div>
    </dialog>
</main>
@include('layouts.footer')
</body>
</html>

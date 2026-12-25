<!DOCTYPE html>
@php
    $validCouponImages = $coupon->gallery_photos;
    $start = $coupon->use_at;
    $end = $coupon->sales_end;
    $hasMultipleImages = $validCouponImages->count() > 1;
    $storePhoto = $coupon->store_photo;
    $hasStoreMap = !empty($coupon->google_map_embed_url);
    $storeWebsite = $coupon->store_website;
    $access = $coupon->stationAccessFor($filters['station_line'] ?? null, $filters['station'] ?? null);
    $duration = $coupon->duration_label;
    $service = trim($coupon->coupon_name.' '.$duration);
    $primaryAccess = $coupon->station_access;
    $storeLabel = $coupon->store_name.($primaryAccess ? '（'.$primaryAccess.'）' : '');
    $visitLabel = $start ? $start->format('Y年n月j日 H:i').'から' : '';
@endphp
<html lang="ja">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    @if ($hasMultipleImages)
        <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">
    @endif
    <link rel="stylesheet" href="{{ versionedAsset('css/site/coupon-card.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/coupon-detail.css') }}">
    <title>{{ $service }}｜{{ $coupon->store_name }}｜ナウポン</title>
    <meta name="description" content="{{ $storeLabel }}で{{ $visitLabel }}使える「{{ $service }}」のクーポンです。料金や購入期限をご確認ください。">
    <link rel="canonical" href="{{ route('coupondetail', ['cid' => $coupon->coupon_code]) }}">
</head>
<body>
@include('layouts.header')
<div class="container coupon-detail-wrap">
    <main class="coupon-detail">
        <div class="coupon-detail-content">
            <div class="coupon-gallery" role="group" aria-label="クーポンの写真">
                <div class="swiper swiper-main">
                    <div class="swiper-wrapper">
                        @forelse ($validCouponImages as $image)
                            <div class="swiper-slide">
                                <img src="{{ $image }}" alt="{{ $coupon->coupon_name }}の写真 {{ $loop->iteration }}">
                            </div>
                        @empty
                            <div class="swiper-slide">
                                <div class="coupon-detail-placeholder">
                                    <span class="coupon-detail-placeholder__title">Nowpon</span>
                                    <span>画像準備中</span>
                                </div>
                            </div>
                        @endforelse
                    </div>
                    @if ($hasMultipleImages)
                        <button type="button" class="swiper-button-prev" aria-label="前の写真"></button>
                        <button type="button" class="swiper-button-next" aria-label="次の写真"></button>
                        <div class="swiper-pagination"></div>
                    @endif
                </div>
                @if ($hasMultipleImages)
                    <div class="swiper swiper-thumbs" aria-label="写真を選択">
                        <div class="swiper-wrapper">
                            @foreach ($validCouponImages as $image)
                                <div class="swiper-slide">
                                    <button type="button" class="coupon-gallery-thumb" aria-label="画像 {{ $loop->iteration }} を表示" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                                        <img src="{{ $image }}" alt="">
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <section class="coupon-purchase" aria-labelledby="coupon-title">
                <header class="coupon-heading">
                    <p class="coupon-genre">
                        <svg viewBox="0 0 26 26" width="20" height="20" aria-hidden="true"><use href="{{ asset('assets/customer/genre-icons.svg') }}#genre-{{ $coupon->genre }}"></use></svg>
                        {{ config('commons.genre')[$coupon->genre] ?? '' }}
                    </p>
                    <h1 id="coupon-title">{{ $coupon->coupon_name }} @if ($duration)<small>{{ $duration }}</small>@endif</h1>
                    <span class="shop">
                        {{ $coupon->store_name }}
                        @if ($access)
                            <span class="place">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12 22C10 19.5 4 13.5 4 9a8 8 0 1 1 16 0c0 4.5-6 10.5-8 13Zm0-10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
                                {{ $access }}
                            </span>
                        @endif
                    </span>
                </header>

                <div class="coupon-ticket{{ $coupon->regular_total >= 100000 ? ' coupon-ticket--wide' : '' }}">
                    <div class="coupon-visit">
                        <span><svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/></svg>利用日時</span>
                        @if ($start)
                            <time datetime="{{ $start->toIso8601String() }}">
                                <span>{{ $start->format('Y年') }}</span>{{ $start->format('n月j日') }}<small>{{ $start->locale('ja')->isoFormat('(ddd)') }}</small>
                                <strong>{{ $start->format('H:i') }}</strong>
                            </time>
                        @else
                            <span>日時未指定</span>
                        @endif
                    </div>
                    @include('site.partials.coupon-price')
                    <dl class="coupon-fees">
                        <div>
                            <dt><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4.5" width="20" height="15" rx="2.5"/><path d="M2 9h20M6 15h4"/></svg>購入時の予約料</dt>
                            <dd>{{ number_format($coupon->reservation_fee) }}<small>円</small></dd>
                        </div>
                        <div>
                            <dt><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4.5 12v8h15v-8m-10 8v-6h5v6M2 9l2.4-5h15.2L22 9M2 9a2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0M7 9l1-5m4 5V4m5 5-1-5"/></svg>来店時のサービス料金</dt>
                            <dd>{{ number_format($coupon->on_site_price) }}<small>円</small></dd>
                        </div>
                    </dl>

                    <div class="cutoff">
                        <time datetime="{{ $end->toIso8601String() }}">
                            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 6.5V12l3.5 2"/></svg>
                            購入期限 <strong>{{ $end->locale('ja')->isoFormat('M/D(ddd) HH:mm') }}まで</strong>
                        </time>
                        <span class="remaining">{{ $coupon->remaining_minute }}</span>
                    </div>
                    <a href="{{ route('checkout', array_merge($filters, ['cid' => $coupon->coupon_code])) }}" class="site-button site-button--primary coupon-detail-buy-button">
                        このクーポンを購入する
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg>
                    </a>
                </div>
            </section>

            @if (trim((string) $coupon->detail) !== '')
                <section class="coupon-ticket-description" aria-labelledby="coupon-description-title">
                    <h2 id="coupon-description-title">クーポンの内容</h2>
                    <div class="coupon-description-text">{{ $coupon->detail }}</div>
                </section>
            @endif

            <section class="coupon-store" id="store-info" aria-labelledby="store-info-title">
                <h2 id="store-info-title">店舗情報</h2>
                <div class="coupon-store-layout">
                    <div class="coupon-store-details">
                        <h3>{{ $coupon->store_name }}</h3>
                        <dl class="store-facts">
                            @if ($coupon->address1 || $coupon->address2 || $coupon->address3)
                                <div>
                                    <dt>住所</dt>
                                    <dd>
                                        @if ($coupon->postal_code)<span class="store-postal">〒{{ $coupon->postal_code }}</span>@endif
                                        {{ config('commons.prefectures')[$coupon->address1] ?? '' }}{{ $coupon->address2 }}{{ $coupon->address3 }}
                                    </dd>
                                </div>
                            @endif
                            @if ($coupon->station)
                                <div>
                                    <dt>アクセス</dt>
                                    <dd>
                                        {{ $coupon->line }} {{ $primaryAccess }}
                                        @if ($coupon->station_2)
                                            <span class="store-access-secondary">{{ $coupon->line_2 }} {{ $coupon->second_station_access }}</span>
                                        @endif
                                    </dd>
                                </div>
                            @endif
                            @if ($coupon->phone_number)
                                <div><dt>電話番号</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $coupon->phone_number) }}">{{ $coupon->phone_number }}</a></dd></div>
                            @endif
                            @if ($storeWebsite)
                                <div><dt>Webサイト</dt><dd><a href="{{ $storeWebsite }}" target="_blank" rel="noopener noreferrer">店舗の公式サイト</a></dd></div>
                            @endif
                        </dl>
                    </div>
                    @if ($storePhoto)
                        <img class="store-image" src="{{ $storePhoto }}" alt="{{ $coupon->store_name }}の店舗写真" loading="lazy">
                    @endif
                    @if ($hasStoreMap)
                        <iframe class="location-map" src="{{ $coupon->google_map_embed_url }}" title="{{ $coupon->store_name }}の地図" loading="lazy" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
                    @endif
                </div>
            </section>

            @if ($same_area_coupons->isNotEmpty())
                <section class="recommend-section" aria-labelledby="recommend-title">
                    <h2 id="recommend-title">同じエリアのクーポン</h2>
                    <div class="recommend-grid">
                        @foreach ($same_area_coupons as $related)
                            @include('site.partials.coupon-card', [
                                'coupon' => $related,
                                'genreLabel' => config('commons.genre')[$related->genre] ?? null,
                            ])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>
</div>
@if ($hasMultipleImages)
    <script src="https://unpkg.com/swiper/swiper-bundle.min.js" defer></script>
    <script src="{{ versionedAsset('js/site/coupon-detail.js') }}" defer></script>
@endif
@include('layouts.footer')
</body>
</html>

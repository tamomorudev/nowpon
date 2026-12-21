<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/coupon-list.css') }}">
    <title>{{ $special_futures->name ?? 'クーポン一覧' }} | ナウポン</title>
</head>
<body>
@include('layouts.header')
@php
    $soon = ($filters['sort'] ?? '') === 'soon';
    $area = ($filters['search'] ?? '') === 'area';
    $genre = $filters['gid'] ?? null;
    $detailFilters = $filters;
    if (!$list_coupons->onFirstPage()) {
        $detailFilters['page'] = $list_coupons->currentPage();
    }
    $categoryFilters = $filters;
    if (($categoryFilters['search'] ?? '') === 'category') {
        unset($categoryFilters['search']);
    }
    $conditions = array_filter([
        $genre !== null ? config('commons.genre')[$genre] : null,
        isset($filters['prefecture']) ? config('commons.prefectures')[$filters['prefecture']] : null,
        $filters['station_line'] ?? null, $filters['station'] ?? null, $filters['keyword'] ?? null,
    ], function ($value) { return $value !== null && $value !== ''; });
    $clearFilters = array_intersect_key($categoryFilters, array_flip(['search', 'id', 'sort']));
@endphp
<main class="container coupon-board">
    <nav class="categories" aria-label="カテゴリで探す">
        <strong>カテゴリで探す</strong>
        <div id="coupon-result-categories">
            @foreach (config('commons.genre') as $key => $name)
                @php
                    $selected = $genre !== null && (string) $key === $genre;
                    $categoryUrl = $categoryFilters;
                    if ($selected) {
                        unset($categoryUrl['gid']);
                    } else {
                        $categoryUrl['gid'] = $key;
                    }
                @endphp
                <a class="cat" href="{{ route('couponlist', $categoryUrl) }}" @if ($selected) aria-current="true" @endif>
                    <svg viewBox="0 0 26 26" aria-hidden="true"><use href="{{ asset('assets/customer/genre-icons.svg') }}#genre-{{ $key }}"></use></svg>
                    {{ $name }}
                </a>
            @endforeach
        </div>
        <div class="category-controls" hidden>
            <button type="button" data-direction="-1" aria-controls="coupon-result-categories" aria-label="前のカテゴリを表示">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.5 3 5.5 8l5 5"/></svg>
            </button>
            <button type="button" data-direction="1" aria-controls="coupon-result-categories" aria-label="次のカテゴリを表示">
                <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M5.5 3 10.5 8l-5 5"/></svg>
            </button>
        </div>
    </nav>

    @if ($special_futures)
        <article class="feature-intro">
            <div>
                <h1>{{ $special_futures->name }}</h1>
                @if ($special_futures->outline)<p>{{ $special_futures->outline }}</p>@endif
                <div>{!! $special_futures->detail !!}</div>
            </div>
            @if ($featureImage = publicImageUrl($special_futures->image))
                <img src="{{ $featureImage }}" alt="">
            @endif
        </article>
    @endif
    <div class="section-top">
        @if ($special_futures)
            <h2>この特集のクーポン</h2>
        @else
            <h1>{{ $area ? 'マイエリアのクーポン' : ($conditions ? '検索結果' : ($soon ? '直近の空き枠一覧' : '新着クーポン')) }}</h1>
        @endif
        <nav class="order-links" aria-label="クーポンの並び順">
            <a href="{{ route('couponlist', array_diff_key($filters, ['sort' => true])) }}" @unless ($soon) aria-current="page" @endunless>新着順</a>
            <a href="{{ route('couponlist', array_merge($filters, ['sort' => 'soon'])) }}" @if ($soon) aria-current="page" @endif>利用日時順</a>
        </nav>
    </div>
    {{-- 検索フォームをリンク先にすると、ブラウザが移動時に親の details を開く。 --}}
    <details class="coupon-search">
        <summary>条件で絞り込む</summary>
        <form id="coupon-search" action="{{ route('couponlist') }}" method="get" aria-label="クーポン検索"
              data-stations-url="{{ route('check_station') }}" data-csrf="{{ csrf_token() }}">
            {{-- 検索の対象と並び順は引き継ぎ、条件を変えたときは最初のページから表示する。 --}}
            @foreach (array_intersect_key($filters, array_flip(['search', 'id', 'gid', 'sort'])) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <div class="coupon-search-heading">
                <strong>条件で絞り込む</strong>
                <a href="{{ $area ? route('couponlist', array_diff_key($filters, ['search' => true])) : route('couponlist', ['search' => 'area']) }}">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.4"/></svg>
                    {{ $area ? 'マイエリアを解除' : 'マイエリアで探す' }}
                </a>
            </div>
            <div class="coupon-search-fields">
                <label>都道府県
                    <select name="prefecture">
                        <option value="">指定しない</option>
                        @foreach (config('commons.prefectures') as $key => $name)
                            <option value="{{ $key }}" {{ (string) ($filters['prefecture'] ?? '') === (string) $key ? 'selected' : '' }}>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>路線
                    <select name="station_line">
                        <option value="">指定しない</option>
                        @if (isset($filters['station_line']))
                            <option selected value="{{ $filters['station_line'] }}">{{ $filters['station_line'] }}</option>
                        @endif
                    </select>
                </label>
                <label>最寄り駅
                    <select name="station" {{ isset($filters['station_line']) || isset($filters['station']) ? '' : 'disabled' }}>
                        <option value="">指定しない</option>
                        @if (isset($filters['station']))
                            <option selected value="{{ $filters['station'] }}">{{ $filters['station'] }}</option>
                        @endif
                    </select>
                </label>
                <label>店舗名・クーポン名
                    <input type="search" name="keyword" maxlength="100" placeholder="例：カット" value="{{ $filters['keyword'] ?? '' }}">
                </label>
                <button type="submit" class="site-button site-button--primary">検索</button>
            </div>
            <p class="coupon-search-status" role="status" aria-live="polite"></p>
            <button class="coupon-search-retry" type="button" data-retry-stations hidden>再読み込み</button>
        </form>
    </details>
    @if ($conditions)
        <div class="board-conditions"><span>{{ implode(' ／ ', $conditions) }}</span><a href="{{ route('couponlist', $clearFilters) }}">条件をクリア</a></div>
    @endif
    <div class="board-rows">
        @forelse ($list_coupons as $coupon)
            @php
                $start = $coupon->use_at;
                $end = $coupon->sales_end;
                $photo = $coupon->photo;
                $access = $coupon->stationAccessFor($filters['station_line'] ?? null, $filters['station'] ?? null);
            @endphp
            <a class="coupon-result" href="{{ route('coupondetail', array_merge($detailFilters, ['cid' => $coupon->coupon_code])) }}">
                <span class="slot-time">
                    @if ($start)
                        <small>{{ $start->format('n/j') }}</small><time class="row-time" datetime="{{ $start->toIso8601String() }}">{{ $start->format('H:i') }}</time>
                    @else
                        <small>日時未指定</small>
                    @endif
                </span>
                <span class="row-picture">
                    @if ($photo)<img src="{{ $photo }}" alt="" loading="lazy">@else<span>画像準備中</span>@endif
                </span>
                <span class="row-shop">
                    @if ($access)<span>{{ $access }}</span>@endif
                    <strong>{{ $coupon->store_name }}</strong>
                </span>
                <span class="row-service">
                    <span class="service-name">
                        <svg viewBox="0 0 26 26" aria-hidden="true"><use href="{{ asset('assets/customer/genre-icons.svg') }}#genre-{{ $coupon->genre }}"></use></svg>
                        <span>{{ $coupon->coupon_name }} @if ($duration = $coupon->duration_label)<small>{{ $duration }}</small>@endif</span>
                    </span>
                    <strong class="row-price">¥{{ number_format($coupon->customer_total) }}</strong>
                    @if ($coupon->discount_rate > 0)
                        <span class="comparison">通常 <s>¥{{ number_format($coupon->regular_total) }}</s> <b>{{ $coupon->discount_rate }}%OFF</b></span>
                    @endif
                </span>
                <span class="limit"><small>購入期限</small>
                    <time datetime="{{ $end->toIso8601String() }}">{{ $end->isToday() ? '本日' : $end->format('n/j') }} {{ $end->format('H:i') }}<span>まで</span></time>
                    <span class="time-left">{{ $coupon->remaining_minute }}</span>
                </span>
                <span class="row-arrow" aria-hidden="true"></span>
            </a>
        @empty
            <p class="empty">現在、発行中のクーポンはありません。</p>
        @endforelse
    </div>
    @if ($list_coupons->isNotEmpty())
        <div class="coupon-pages">
            @if ($list_coupons->hasPages())
                <p>{{ number_format($list_coupons->firstItem()) }}〜{{ number_format($list_coupons->lastItem()) }}件 / 全{{ number_format($list_coupons->total()) }}件</p>
                @php
                    // 小さい画面でも直接ページを選べるよう、現在地を含む最大3ページを表示する。
                    $lastPage = $list_coupons->lastPage();
                    $firstPageLink = max(1, min($list_coupons->currentPage() - 1, $lastPage - 2));
                @endphp
                <nav aria-label="クーポン一覧のページ切り替え">
                    @if ($list_coupons->onFirstPage())
                        <span aria-disabled="true">前へ</span>
                    @else
                        <a href="{{ $list_coupons->previousPageUrl() }}" rel="prev">前へ</a>
                    @endif
                    @foreach ($list_coupons->getUrlRange($firstPageLink, min($firstPageLink + 2, $lastPage)) as $page => $url)
                        @if ($page === $list_coupons->currentPage())
                            <span aria-current="page" aria-label="{{ $page }}ページ目">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" aria-label="{{ $page }}ページ目">{{ $page }}</a>
                        @endif
                    @endforeach
                    @if ($list_coupons->hasMorePages())
                        <a href="{{ $list_coupons->nextPageUrl() }}" rel="next">次へ</a>
                    @else
                        <span aria-disabled="true">次へ</span>
                    @endif
                </nav>
            @else
                <p>全{{ number_format($list_coupons->total()) }}件</p>
            @endif
        </div>
    @endif
</main>
@include('layouts.footer')
{{-- カテゴリと検索欄はそれぞれの読込完了時に初期化し、検索欄への移動を待たせない。 --}}
<script src="{{ versionedAsset('js/site/category-scroll.js') }}" async></script>
<script src="{{ versionedAsset('js/site/search.js') }}" async></script>
</body>
</html>

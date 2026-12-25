<!DOCTYPE html>
@php
    $soon = ($filters['sort'] ?? '') === 'soon';
    $genre = $filters['gid'] ?? null;
    $genreName = $categories[$genre] ?? null;
    $currentPage = $list_coupons->currentPage();
    $lastPage = $list_coupons->lastPage();
    $detailFilters = $filters;
    $pageLabel = '';
    if ($currentPage > 1) {
        $detailFilters['page'] = $currentPage;
        $pageLabel = '（'.$currentPage.'ページ目）';
    }
    $allCategories = Arr::except($filters, 'gid');
    // 選択欄での変更と同じく、上位の条件を外したときは連動する路線・駅も外す。
    $removeKeys = [
        'prefecture' => ['prefecture', 'station_line', 'station'],
        'station_line' => ['station_line', 'station'],
    ];
    $conditions = array_filter([
        'gid' => $genreName,
        'prefecture' => isset($filters['prefecture']) ? config('commons.prefectures')[$filters['prefecture']] : null,
        'station_line' => $filters['station_line'] ?? null,
        'station' => $filters['station'] ?? null,
        'keyword' => $filters['keyword'] ?? null,
    ], function ($value) { return $value !== null && $value !== ''; });
    // 「条件をクリア」は特集・マイエリアと並び順を維持する。
    $clearFilters = Arr::only($filters, ['search', 'id', 'sort']);
    if ($area) {
        $conditions = ['search' => 'マイエリア'] + $conditions;
    }

    $heading = $special_futures->name ?? ($genreName ? $genreName.'のクーポン一覧' : 'クーポン一覧');
    $outline = trim($special_futures->outline ?? '');
    // 複数ページでは並び順によって各ページに載るクーポンが変わる。
    $canonicalFilters = $soon && $lastPage > 1 ? $detailFilters : Arr::except($detailFilters, 'sort');
@endphp
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $heading }}{{ $pageLabel }} | ナウポン</title>
    @if ($area)
        <meta name="robots" content="noindex">
    @else
        <meta name="description" content="{{ $outline ?: $heading.'。エリアや最寄り駅から空き枠を探して、利用日時や料金、購入期限を比較できます。' }}">
        <link rel="canonical" href="{{ route('couponlist', $canonicalFilters) }}">
    @endif
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/coupon-card.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/coupon-list.css') }}">
</head>
<body>
@include('layouts.header')
<main class="container coupon-board" aria-labelledby="list-title">
    @if ($special_futures)
        <article class="feature-intro">
            <div>
                <h1 id="list-title">{{ $heading }}</h1>
                @if ($outline)<p>{{ $outline }}</p>@endif
                <div>{!! $special_futures->detail !!}</div>
            </div>
            @if ($featureImage = publicImageUrl($special_futures->image))
                <img src="{{ $featureImage }}" alt="">
            @endif
        </article>
    @else
        <h1 id="list-title" class="visually-hidden">{{ $heading }}</h1>
    @endif
    @if (count($categories) > 1)
        <nav class="categories" aria-label="カテゴリで探す">
            <strong>カテゴリで探す</strong>
            <a class="category-all" href="{{ route('couponlist', $allCategories) }}" @if ($genre === null) aria-current="true" @endif>すべて</a>
            <div id="coupon-result-categories">
                @foreach ($categories as $key => $name)
                    @php
                        $selected = $genre !== null && (string) $key === $genre;
                        $categoryUrl = $selected ? $allCategories : array_merge($filters, ['gid' => $key]);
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
    @endif

    {{-- 検索フォームをリンク先にすると、ブラウザが移動時に親の details を開く。 --}}
    <details class="coupon-search">
        <summary>
            <svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true"><path d="M3 7h4m4 0h10M3 17h10m4 0h4"/><circle cx="9" cy="7" r="2.3"/><circle cx="15" cy="17" r="2.3"/></svg>
            条件で絞り込む
        </summary>
        <form id="coupon-search" action="{{ route('couponlist') }}" method="get" aria-label="クーポン検索"
              @if ($area) data-area-prefecture="{{ $areaPrefecture }}" @endif
              data-stations-url="{{ route('check_station') }}" data-csrf="{{ csrf_token() }}">
            {{-- 検索の対象と並び順は引き継ぎ、条件を変えたときは最初のページから表示する。 --}}
            @foreach (Arr::only($filters, ['search', 'id', 'gid', 'sort']) as $name => $value)
                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
            @endforeach
            <div class="coupon-search-fields">
                @unless ($area)
                    <label>都道府県
                        <select name="prefecture">
                            <option value="">指定しない</option>
                            @foreach (config('commons.prefectures') as $key => $name)
                                <option value="{{ $key }}" {{ (string) ($filters['prefecture'] ?? '') === (string) $key ? 'selected' : '' }}>{{ $name }}</option>
                            @endforeach
                        </select>
                    </label>
                @endunless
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
            @if (!$special_futures && !$area)
                <a class="my-area" href="{{ route('couponlist', ['search' => 'area'] + Arr::only($filters, ['gid', 'keyword', 'sort'])) }}">
                    <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.4"/></svg>
                    マイエリアで探す
                </a>
            @endif
        </form>
    </details>
    @if ($conditions)
        <nav class="board-conditions" aria-label="選択中の条件">
            @foreach ($conditions as $key => $label)
                <a href="{{ route('couponlist', Arr::except($filters, $removeKeys[$key] ?? $key)) }}" aria-label="{{ $label }}を解除">
                    <span>{{ $label }}</span>
                    <svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path d="M5 5l14 14M19 5 5 19"/></svg>
                </a>
            @endforeach
            @if ($filters !== $clearFilters)
                <a class="clear" href="{{ route('couponlist', $clearFilters) }}">条件をクリア</a>
            @endif
        </nav>
    @endif

    <div class="section-top">
        <h2 class="result-count"><span class="visually-hidden">検索結果 </span>全{{ number_format($list_coupons->total()) }}件</h2>
        <nav class="order-links" aria-label="クーポンの並び順">
            <a href="{{ route('couponlist', Arr::except($filters, 'sort')) }}" @unless ($soon) aria-current="page" @endunless>新着順</a>
            <a href="{{ route('couponlist', array_merge($filters, ['sort' => 'soon'])) }}" @if ($soon) aria-current="page" @endif>利用日時順</a>
        </nav>
    </div>
    @forelse ($list_coupons as $coupon)
        @include('site.partials.coupon-row', [
            'detailParams' => array_merge($detailFilters, ['cid' => $coupon->coupon_code]),
        ])
    @empty
        <p class="empty">{{ $conditions || $special_futures ? '条件に合うクーポンはありません。' : '現在、発行中のクーポンはありません。' }}</p>
    @endforelse
    @if ($lastPage > 1)
        <div class="coupon-pages">
            <p>{{ number_format($list_coupons->firstItem()) }}〜{{ number_format($list_coupons->lastItem()) }}件 / 全{{ number_format($list_coupons->total()) }}件</p>
            @php
                // 前後のページを含む最大3件のリンクを「前へ」「次へ」でも使う。
                $firstPageLink = max(1, min($currentPage - 1, $lastPage - 2));
                $pageLinks = $list_coupons->getUrlRange($firstPageLink, min($firstPageLink + 2, $lastPage));
                if ($firstPageLink === 1) {
                    $pageLinks[1] = route('couponlist', $filters);
                }
            @endphp
            <nav aria-label="クーポン一覧のページ切り替え">
                @if ($currentPage === 1)
                    <span aria-disabled="true">前へ</span>
                @else
                    <a href="{{ $pageLinks[$currentPage - 1] }}" rel="prev">前へ</a>
                @endif
                @foreach ($pageLinks as $page => $url)
                    @if ($page === $currentPage)
                        <span aria-current="page" aria-label="{{ $page }}ページ目">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" aria-label="{{ $page }}ページ目">{{ $page }}</a>
                    @endif
                @endforeach
                @if ($currentPage < $lastPage)
                    <a href="{{ $pageLinks[$currentPage + 1] }}" rel="next">次へ</a>
                @else
                    <span aria-disabled="true">次へ</span>
                @endif
            </nav>
        </div>
    @endif
</main>
@include('layouts.footer')
{{-- カテゴリと検索欄はそれぞれの読込完了時に初期化し、検索欄への移動を待たせない。 --}}
@if (count($categories) > 1)
    <script src="{{ versionedAsset('js/site/category-scroll.js') }}" async></script>
@endif
<script src="{{ versionedAsset('js/site/search.js') }}" async></script>
</body>
</html>

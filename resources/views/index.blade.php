<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ナウポン｜空き枠のクーポンを探す</title>
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/coupon-card.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/home.css') }}">
    <script src="{{ versionedAsset('js/site/category-scroll.js') }}" defer></script>
    <script src="{{ versionedAsset('js/site/home.js') }}" defer></script>
</head>
<body>
@include('layouts.header')
<main class="home-page">
    <section class="hero" aria-label="ナウポンのご紹介">
        <div class="hero-photos" id="hero-photos" role="group" aria-roledescription="カルーセル" aria-label="トップバナー">
            {{-- 写真と見出しを一緒に送り、隣のバナーに文字が重ならないようにする。 --}}
            <div class="hero-scene">
                <div class="hero-services">
                    <img src="{{ asset('assets/customer/hero-haircut.jpg') }}" alt="美容師に髪を整えてもらい笑顔のお客様" width="900" height="601" fetchpriority="high">
                    <img src="{{ asset('assets/customer/hero-relaxation.jpg') }}" alt="肩のマッサージを受ける女性" width="900" height="600">
                    <img src="{{ asset('assets/customer/hero-trimming.jpg') }}" alt="顔まわりの毛を整えてもらう白い小型犬" width="1000" height="667">
                </div>
                <h1 class="hero-inner">予定に合う空き枠を<br>お得に見つける</h1>
            </div>
            <a class="hero-stores" href="{{ url('/about/for-stores') }}/">
                <span class="store-invite">
                    空いた予約枠をクーポンに
                    <strong>掲載店舗を募集中</strong>
                    <span class="store-fees">月額利用料 <b>0</b>円<span>手数料のみ</span></span>
                    <span class="store-guide" data-pause-on-hover>掲載について詳しく見る<span aria-hidden="true">→</span></span>
                </span>
                <img src="{{ asset('assets/customer/hero-store.svg') }}" width="500" height="280" alt="">
            </a>
        </div>
        <div class="carousel-tools hero-tools" hidden>
            <button type="button" class="previous" aria-controls="hero-photos" aria-label="前のバナーを表示">‹</button>
            <div class="pages" role="group" aria-label="バナーを選ぶ"></div>
            <button type="button" class="next" aria-controls="hero-photos" aria-label="次のバナーを表示">›</button>
        </div>
    </section>

    <div class="home-content">
        @if ($information->isNotEmpty())
            <section class="notices" aria-labelledby="notice-title">
                <div class="section-head">
                    <h2 id="notice-title">お知らせ</h2>
                </div>
                <ul>
                    @foreach ($information as $info)
                        @php($publishedAt = \Carbon\Carbon::parse($info->start_date))
                        <li>
                            <time datetime="{{ $publishedAt->toDateString() }}">{{ $publishedAt->format('Y.m.d') }}</time>
                            <span>{{ $info->name }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="recent" aria-labelledby="recent-title">
            <div class="section-head">
                <h2 id="recent-title">新着クーポン</h2>
                <a class="more-link" href="{{ route('couponlist') }}">すべてのクーポンを見る <span aria-hidden="true">›</span></a>
            </div>
            @if ($new_coupons->isNotEmpty())
                <div class="slots coupon-track" id="new-coupons" role="region" aria-roledescription="カルーセル" aria-label="新着クーポン">
                    @foreach ($new_coupons as $coupon)
                        @include('site.partials.coupon-card', ['showPr' => true])
                    @endforeach
                </div>
                <div class="carousel-tools" hidden>
                    <button type="button" class="previous" aria-controls="new-coupons" aria-label="前のクーポンを表示">‹</button>
                    <div class="pages" role="group" aria-label="クーポンのページを選ぶ"></div>
                    <button type="button" class="next" aria-controls="new-coupons" aria-label="次のクーポンを表示">›</button>
                </div>
            @else
                <p class="home-empty">現在、販売中のクーポンはありません。</p>
            @endif
        </section>

        <section class="categories" aria-labelledby="category-title">
            <div class="section-head">
                <h2 id="category-title">カテゴリからクーポンを探す</h2>
                <div class="category-controls" hidden>
                    <button type="button" data-direction="-1" aria-controls="category-items" aria-label="前のカテゴリを表示">
                        <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M10.5 3 5.5 8l5 5"/></svg>
                    </button>
                    <button type="button" data-direction="1" aria-controls="category-items" aria-label="次のカテゴリを表示">
                        <svg viewBox="0 0 16 16" width="16" height="16" aria-hidden="true"><path d="M5.5 3 10.5 8l-5 5"/></svg>
                    </button>
                </div>
            </div>
            <div class="tiles" id="category-items">
                @foreach (config('commons.genre') as $genreId => $genre)
                    @php($genreImage = 'assets/customer/genre-'.$genreId.'.jpg')
                    <a href="{{ route('couponlist', ['search' => 'category', 'gid' => $genreId]) }}">
                        <img src="{{ versionedAsset($genreImage) }}" alt="" loading="lazy">
                        <span>{{ $genre }} <span aria-hidden="true">›</span></span>
                    </a>
                @endforeach
            </div>
            <a class="area-search-link" href="{{ route('couponlist') }}#coupon-search">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M19 10c0 5-7 11-7 11S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2.4"/></svg>
                エリア・駅から探す <span aria-hidden="true">›</span>
            </a>
        </section>

        <section class="upcoming" id="upcoming" aria-labelledby="upcoming-title">
            <div class="section-head">
                <h2 id="upcoming-title">直近の空き枠一覧</h2>
                @if ($upcoming_coupons->isNotEmpty())
                    <a class="more-link" href="{{ route('couponlist', ['sort' => 'soon']) }}">すべての空き枠を見る <span aria-hidden="true">›</span></a>
                @endif
            </div>
            {{-- 一覧と同じ来店日時順で表示し、詳細から戻ったときにもこの並びを保つ。 --}}
            @forelse ($upcoming_coupons as $coupon)
                @php($start = $coupon->use_at)
                @php($end = $coupon->sales_end)
                @php($photo = $coupon->photo)
                <a class="upcoming-row" href="{{ route('coupondetail', ['cid' => $coupon->coupon_code, 'sort' => 'soon']) }}">
                    <span class="upcoming-when"><time datetime="{{ $start->toIso8601String() }}"><small>{{ $start->format('n/j') }}</small><strong>{{ $start->format('H:i') }}</strong></time></span>
                    <span class="upcoming-photo">
                        @if ($photo)
                            <img src="{{ $photo }}" alt="" loading="lazy">
                        @else
                            <span class="upcoming-placeholder">画像準備中</span>
                        @endif
                    </span>
                    <span class="upcoming-shop"><small>{{ $coupon->station_access }}</small><strong>{{ $coupon->store_name }}</strong></span>
                    <span class="upcoming-service">
                        <span>{{ $coupon->coupon_name }} @if ($duration = $coupon->duration_label)<span class="duration">{{ $duration }}</span>@endif</span>
                        <strong aria-label="利用総額 {{ number_format($coupon->customer_total) }}円">¥{{ number_format($coupon->customer_total) }}</strong>
                    </span>
                    <span class="upcoming-deadline"><small>購入期限</small><time datetime="{{ $end->toIso8601String() }}">{{ $end->format('n/j H:i') }}</time></span>
                    <span class="upcoming-arrow" aria-hidden="true">›</span>
                </a>
            @empty
                <p class="home-empty">現在、販売中の空き枠はありません。</p>
            @endforelse
        </section>

        <section class="features" id="features" aria-labelledby="feature-title">
            <div class="section-head"><h2 id="feature-title">特集</h2></div>
            @if ($special_futures->isNotEmpty())
                <div class="feature-list">
                    @foreach ($special_futures as $feature)
                        <a class="feature-card" href="{{ route('couponlist', ['search' => 'special_futures', 'id' => $feature->id]) }}">
                            @if ($featureImage = publicImageUrl($feature->image))
                                <img src="{{ $featureImage }}" alt="" loading="lazy">
                            @endif
                            <div class="feature-copy">
                                <h3>{{ $feature->name }}</h3>
                                @if ($feature->outline)<p>{{ $feature->outline }}</p>@endif
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="home-empty">現在開催されている特集はありません。</p>
            @endif
        </section>

        @guest('web')
            <section class="member-invite" aria-labelledby="member-invite-title">
                <img src="{{ asset('assets/customer/member-area.svg') }}" width="144" height="108" alt="" loading="lazy">
                <div>
                    <h2 id="member-invite-title">急な空き枠がお得なクーポンに</h2>
                    <p>無料で会員登録して「マイエリア」で<span>近くのお店のクーポンをチェック。</span><br>予定が合えばその場で購入できます。</p>
                </div>
                <nav class="member-actions" aria-label="ログインと新規会員登録">
                    @yield('guest-links')
                </nav>
            </section>
        @endguest
    </div>
</main>
@include('layouts.footer')
</body>
</html>

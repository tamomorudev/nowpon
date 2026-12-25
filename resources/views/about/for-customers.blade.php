<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="robots" content="nofollow">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="キャンセルなどで急に空いたお店の予約枠が日時限定クーポンに。予定が合う枠に出会えたらお得に利用できるナウポン。">
  <title>ナウポン｜予定が合えば美容もケアもお得に</title>
  <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
  <link rel="stylesheet" href="{{ versionedAsset('about/assets/layout.css') }}">
  <link rel="stylesheet" href="{{ versionedAsset('about/assets/customers.css') }}">
  <script src="/about/assets/landing.js?v=20261129" defer></script>
</head>
<body id="top">
  @component('layouts.header', ['logoHref' => '#top', 'logoLabel' => 'ナウポンのページ先頭へ'])
    <nav class="header-nav" aria-label="メインナビゲーション">
      <a class="nav-text" href="/about/for-stores">店舗の方へ</a>
      <a class="button button-gold header-search" href="/">空き枠を見てみる<svg class="arrow" viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
    </nav>
  @endcomponent
  <main id="main" class="consumer-photos">
    <section class="hero" aria-labelledby="hero-title">
      <div class="hero-stage">
        <!-- 写真を枠の高さに合わせて切り抜くため、sizesには切り抜く前の表示幅を指定する。 -->
        <div class="hero-media">
          <div class="hero-photo hero-photo-hair">
            <img src="/about/assets/consumer/salon-bob.jpg"
              srcset="/about/assets/consumer/salon-bob-832.jpg 832w, /about/assets/consumer/salon-bob.jpg 1440w"
              sizes="(max-width: 520px) clamp(278px, 81vw, 405px), (max-width: 1100px) 500px, 900px"
              alt="美容師にボブを整えてもらうお客さまの横顔" width="1440" height="961">
          </div>
          <div class="hero-photo hero-photo-body">
            <img src="/about/assets/consumer/bodywork.jpg"
              srcset="/about/assets/consumer/bodywork-832.jpg 832w, /about/assets/consumer/bodywork.jpg 1600w"
              sizes="(max-width: 520px) clamp(278px, 81vw, 405px), (max-width: 1100px) 500px, 900px"
              alt="施術者がタオル越しにお客さまの腰をほぐす様子" width="1600" height="1066">
          </div>
          <div class="hero-photo hero-photo-pet">
            <img src="/about/assets/consumer/dog-at-groomer.jpg"
              srcset="/about/assets/consumer/dog-at-groomer-832.jpg 832w, /about/assets/consumer/dog-at-groomer.jpg 1440w"
              sizes="(max-width: 520px) clamp(278px, 81vw, 405px), (max-width: 1100px) 500px, 900px"
              alt="トリミング台の上で顔まわりの毛を整えてもらう小型犬" width="1440" height="960">
          </div>
        </div>
        <div class="hero-copy">
          <h1 id="hero-title"><span>予定が合えば</span><span>美容もケアも</span><span><mark>お得に。</mark></span></h1>
          <p>急に空いたお店の予約枠が<br><span class="phrase">お得な日時限定クーポンに。</span></p>
          <a class="button button-gold hero-search" href="/site/couponlist">空き枠を見てみる<svg class="arrow" viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
        </div>
      </div>
      <ul class="categories" aria-label="掲載サービスのジャンル">
        <li>美容室</li><li>整体</li><li>マッサージ</li><li>エステ</li><li>ヘッドスパ</li><li>トリミング</li>
      </ul>
    </section>

    <section class="about" id="about" aria-labelledby="about-title">
      <div class="section-inner about-layout">
        <div class="about-copy">
          <h2 id="about-title"><span class="phrase">空いた予約枠が</span><br><span class="phrase"><mark>お得なクーポンに</mark></span></h2>
          <p>キャンセルなどで空いた時間だけを<br class="desktop-break">お店がお得な価格で掲載しています。</p>
        </div>
        <!-- 空いた行と券面を同じ色でつなぎ、空き枠がクーポンになる関係を一枚の図で示す。 -->
        <figure class="vacancy-diagram" aria-label="お店の空き枠を日時限定クーポンとして販売">
          <table class="schedule">
            <caption>お店の予約枠</caption>
            <tbody>
              <tr><th scope="row">午前</th><td>予約あり</td></tr>
              <tr class="vacant"><th scope="row">午後</th><td><span class="phrase">キャンセルで</span><span class="phrase">空き</span></td></tr>
              <tr><th scope="row">夕方</th><td>予約あり</td></tr>
            </tbody>
          </table>
          <svg class="conversion-arrow" viewBox="0 0 48 48" aria-hidden="true"><path d="M0 14h27V4l21 20-21 20V34H0Z"/></svg>
          <div class="result-ticket">
            <svg class="ticket-shape" viewBox="0 0 280 248" preserveAspectRatio="none" aria-hidden="true"><path class="ticket-outline-wide" d="M12 0h256l12 12v126a20 20 0 0 0 0 40v58l-12 12H12L0 236v-58a20 20 0 0 0 0-40V12Z"/><path class="ticket-outline-stack" d="M12 0h256l12 12v92a20 20 0 0 0 0 40v92l-12 12H12L0 236v-92a20 20 0 0 0 0-40V12Z"/></svg>
            <div class="ticket-content">
              <p class="ticket-title"><svg class="ticket-clock" viewBox="0 0 40 40" aria-hidden="true"><circle cx="20" cy="20" r="17"/><path d="M20 10v11h10"/></svg><span>日時限定<br>クーポン</span></p>
              <p class="ticket-benefit">指定の日時に<br>お得に利用</p>
            </div>
          </div>
          <figcaption>その日時に行ける人がお得に利用できます。</figcaption>
        </figure>
      </div>
    </section>

    <section class="coupon-examples section-inner" id="examples" aria-labelledby="examples-title">
      <div class="examples-heading">
        <h2 id="examples-title">予定が合えばラッキー</h2>
        <p>急に空いた予約枠がクーポンに。<br>その時間に行けるならお得に利用できます。</p>
      </div>
      <!-- 店舗・日時・料金はローカルのサンプルデータを使い、各カードから該当ジャンルの一覧へつなぐ。 -->
      <div class="examples-list" role="list" aria-label="クーポンの掲載例">
        <article class="example-card" role="listitem">
          <a href="/site/couponlist?search=category&amp;gid=0">
            <div class="example-card-photo">
              <img src="/about/assets/examples/haircut.jpg" alt="美容師が持ち上げた髪にハサミを入れる様子とお客さまの表情" width="852" height="568" loading="lazy" decoding="async">
              <time datetime="2026-11-18T12:00:00+09:00"><span>空き枠</span>11/18 12:00</time>
            </div>
            <p class="example-card-area">美容院・恵比寿</p>
            <h3>似合わせカット <span class="phrase">45分</span></h3>
            <div class="example-card-bottom"><p>hair atelier noka</p><p class="example-card-price"><span class="example-card-regular">通常 <del>6,325円</del></span><span class="example-card-price-label">利用総額</span>4,025<small>円</small></p></div>
            <p class="example-card-deadline">11/18 11:00まで購入可</p>
            <p class="example-card-destination">美容院の空き枠を見る <span aria-hidden="true">↗</span></p>
          </a>
        </article>
        <article class="example-card" role="listitem">
          <a href="/site/couponlist?search=category&amp;gid=0">
            <div class="example-card-photo">
              <img src="/about/assets/examples/head-spa.jpg" alt="顔に白いタオルをかけたお客さまがシャンプー台で髪を流してもらう様子" width="852" height="568" loading="lazy" decoding="async">
              <time datetime="2026-11-18T15:00:00+09:00"><span>空き枠</span>11/18 15:00</time>
            </div>
            <p class="example-card-area">ヘッドスパ・吉祥寺</p>
            <h3>リラックスヘッドスパ <span class="phrase">60分</span></h3>
            <div class="example-card-bottom"><p>ヘアサロン mellow</p><p class="example-card-price"><span class="example-card-regular">通常 <del>8,050円</del></span><span class="example-card-price-label">利用総額</span>4,600<small>円</small></p></div>
            <p class="example-card-deadline">11/18 14:00まで購入可</p>
            <p class="example-card-destination">美容院の空き枠を見る <span aria-hidden="true">↗</span></p>
          </a>
        </article>
        <article class="example-card" role="listitem">
          <a href="/site/couponlist?search=category&amp;gid=1">
            <div class="example-card-photo">
              <img src="/about/assets/examples/seitai.jpg" alt="施術者がベッドに横たわるお客さまの脚を支える様子" width="852" height="568" loading="lazy" decoding="async">
              <time datetime="2026-11-18T11:00:00+09:00"><span>空き枠</span>11/18 11:00</time>
            </div>
            <p class="example-card-area">整体・中目黒</p>
            <h3>全身整体 <span class="phrase">60分</span></h3>
            <div class="example-card-bottom"><p>ひだまり整体室</p><p class="example-card-price"><span class="example-card-regular">通常 <del>6,900円</del></span><span class="example-card-price-label">利用総額</span>3,450<small>円</small></p></div>
            <p class="example-card-deadline">11/18 10:00まで購入可</p>
            <p class="example-card-destination">整体の空き枠を見る <span aria-hidden="true">↗</span></p>
          </a>
        </article>
        <article class="example-card" role="listitem">
          <a href="/site/couponlist?search=category&amp;gid=10">
            <div class="example-card-photo">
              <img src="/about/assets/examples/dog-grooming.jpg" alt="トリマーがハサミでシュナウザーの眉まわりの毛を整える様子" width="852" height="568" loading="lazy" decoding="async">
              <time datetime="2026-11-19T11:00:00+09:00"><span>空き枠</span>11/19 11:00</time>
            </div>
            <p class="example-card-area">トリミング・恵比寿</p>
            <h3>小型犬のトリミング <span class="phrase">90分</span></h3>
            <div class="example-card-bottom"><p>pet salon nico</p><p class="example-card-price"><span class="example-card-regular">通常 <del>10,350円</del></span><span class="example-card-price-label">利用総額</span>6,900<small>円</small></p></div>
            <p class="example-card-deadline">11/19 10:00まで購入可</p>
            <p class="example-card-destination">トリミングの空き枠を見る <span aria-hidden="true">↗</span></p>
          </a>
        </article>
      </div>
      <div class="examples-footer">
        <p>架空の店舗・クーポンによる掲載例</p>
        <a class="text-action" href="/site/couponlist">空き枠を見てみる<svg class="arrow" viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
      </div>
    </section>

    <section class="coupon-section section-inner" id="coupon" aria-labelledby="coupon-title">
      <h2 id="coupon-title"><span class="phrase">行ける日時が</span><span class="phrase">見つかったら</span><img class="coupon-bulb" src="/about/assets/consumer/heading-bulb.webp" alt="" width="192" height="192"></h2>
      <article class="coupon-feature" aria-labelledby="coupon-name">
        <figure class="coupon-photo">
          <img src="/about/assets/consumer/hair-rinse.jpg" alt="白いシャンプー台で髪をすすいでもらうお客さま" width="1200" height="800" loading="lazy">
        </figure>
        <div class="coupon-details">
          <p class="example-label">クーポンの表示例</p>
          <h3 id="coupon-name">リラックスヘッドスパ <span class="phrase">60分</span></h3>
          <p class="coupon-store">ヘアサロン mellow</p>
          <dl class="coupon-dates">
            <div><dt>利用日時</dt><dd><time datetime="2026-11-18T15:00:00+09:00">11/18（水）15:00</time></dd></div>
            <div><dt>購入期限</dt><dd><time datetime="2026-11-18T14:00:00+09:00">11/18（水）14:00</time></dd></div>
          </dl>
          <div class="detail-price">
            <p class="regular-price">通常 <del>8,050円</del></p>
            <p class="total-price"><span>利用総額</span><strong>4,600<small>円</small></strong></p>
          </div>
          <!-- 総額と内訳を離さず、同じ表示例の中で購入時・来店時の支払いを区別する。 -->
          <dl class="payment-breakdown" aria-label="利用総額の支払い内訳">
            <div class="payment-row">
              <dt>購入時</dt>
              <dd class="payment-amount"><span>予約料</span><strong>600<small>円</small></strong></dd>
              <dd class="payment-method"><svg viewBox="0 0 32 28" aria-hidden="true"><rect x="2" y="4" width="28" height="21" rx="3"/><path d="M2 11h28M7 18h5"/></svg><span>オンラインで<br>クレジットカード決済</span></dd>
            </div>
            <div class="payment-row">
              <dt>来店時</dt>
              <dd class="payment-amount"><span>サービス料金</span><strong>4,000<small>円</small></strong></dd>
              <dd class="payment-method"><svg viewBox="0 0 32 32" aria-hidden="true"><path d="m3 12 4-8h18l4 8M3 12q0 7 7 3 6 4 12 0 7 4 7-3M6 17v12h20V17M11 29V19h7v10M12 4l-2 8M20 4l2 8"/></svg><span>お店で<br>お支払い</span></dd>
            </div>
          </dl>
          <a class="screen-link" href="/about/assets/consumer/customer-detail.webp?v=20261221" data-screen-title="クーポン詳細の画面例">クーポンの画面例を見る<svg class="arrow" viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
        </div>
      </article>
    </section>

    <section class="section-inner" id="search" aria-labelledby="search-title">
      <div class="search-layout">
        <img class="search-street" src="/about/assets/consumer-search-street-20261109.jpg" alt="" width="2172" height="724" loading="lazy" decoding="async">
        <div class="search-copy">
          <svg class="search-clock" viewBox="0 0 192 77" aria-hidden="true">
            <path d="M49 12C31 5 13 13 7 29C0 46 11 64 27 70C42 76 61 68 67 51C69 45 70 39 68 34" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
            <path d="M28 30l9 11 18 11" fill="none" stroke="currentColor" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="37" cy="41" r="3" fill="currentColor"/>
            <path d="M46 35l7-22c6 3 13 9 15 16c-8 0-14 2-22 6Z" fill="#dca642"/>
            <path d="M60 29c22 8 34-5 51-11c23-8 48 1 75 33" fill="none" stroke="#dca642" stroke-width="2.2" stroke-linecap="round"/>
            <path d="m61 10 3-6m4 10 5-4m0 10 6-2" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/>
          </svg>
          <h2 id="search-title"><span class="phrase">行ける時間に</span><br><span class="phrase">お得があるかも</span></h2>
          <a class="button button-gold" href="/site/couponlist">空き枠を見てみる<svg class="arrow" viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
        </div>
      </div>
    </section>

    <aside id="merchant" class="merchant-invitation section-inner" aria-labelledby="merchant-title">
      <img src="/about/assets/consumer/salon-seats.jpg" alt="木の床の美容室で白いカットチェアが鏡の前に並んでいる" width="1050" height="700" loading="lazy">
      <div class="merchant-copy">
        <h2 id="merchant-title"><span class="phrase">空き枠を掲載したい</span><span class="phrase">店舗の方へ</span></h2>
        <p>急に空いた予約枠を日時限定で販売できます。</p>
        <a class="button button-outline" href="/about/for-stores">店舗向けのご案内<svg class="arrow" viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
      </div>
    </aside>
  </main>
  <footer class="site-footer" id="footer">
    <div class="section-inner footer-inner">
      <nav aria-label="フッターナビゲーション">
        <a href="/site/terms">利用規約</a>
        <a href="/site/privacypolicy">プライバシーポリシー</a>
        <a href="/site/contact">お問い合わせ</a>
      </nav>
      <p>© <span id="year">2026</span> ナウポン</p>
    </div>
  </footer>
</body>
</html>

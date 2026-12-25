<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="robots" content="nofollow">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="急に空いた予約枠を日時限定クーポンに。ナウポンなら月額利用料0円で、空いた日時・メニュー・価格をお店で設定できます。">
  <title>店舗向け｜ナウポン 空いた予約枠を来店のきっかけに</title>
  <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
  <link rel="stylesheet" href="{{ versionedAsset('about/assets/layout.css') }}">
  <link rel="stylesheet" href="{{ versionedAsset('about/assets/stores.css') }}">
  <script src="/about/assets/landing.js?v=20261129" defer></script>
</head>
<body>
  @component('layouts.header', ['logoHref' => '/about/for-customers', 'logoLabel' => 'ナウポンのお客さま向けページへ'])
    <nav class="header-nav" aria-label="店舗向けナビゲーション">
      <a class="consumer-link" href="/about/for-customers">お客さま向け</a>
      <a href="/store/">ログイン</a>
      <a class="cta" href="/site/contact">掲載相談</a>
    </nav>
  @endcomponent
  <main id="main">
    <section class="store-intro" aria-labelledby="store-intro-title">
      <div class="hero-stage store-intro__inner">
        <div class="store-intro__copy">
          <h1 id="store-intro-title"><span class="store-intro__lead">急に空いた予約枠を、</span><br><span class="store-intro__accent">来店</span>のきっかけに。</h1>
          <p class="store-intro__description">空いた日時だけを<wbr>クーポンとして掲載できます。</p>
        </div>
        <figure class="store-intro__scene">
          <img class="store-intro__art" src="/about/assets/store-intro-greenway-20261128.webp"
            srcset="/about/assets/store-intro-greenway-800.webp 800w, /about/assets/store-intro-greenway-20261128.webp 1536w"
            sizes="(max-width: 640px) min(100vw, 400px), min(52vw, 920px)"
            alt="並木道の右手にあるお店。空席が見える入口と手前のクーポンが金色の線でつながっています。" width="1536" height="1024" decoding="async">
          <figcaption class="store-intro__ticket">
            <span class="store-intro__ticket-face"><span>空き枠クーポン</span><time datetime="15:00">15:00</time></span>
          </figcaption>
        </figure>
        <div class="store-intro__offer">
          <p class="store-intro__fee">
            <span>月額利用料 <strong>0<small>円</small></strong></span>
            <span>手数料のみ</span>
          </p>
          <div class="store-intro__actions">
            <a class="store-intro__action" href="/site/contact">掲載について相談する<svg viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
          </div>
        </div>
      </div>
    </section>
    <section class="vacancy-story" aria-labelledby="vacancy-title">
      <div class="section-inner store-detail vacancy-layout">
        <div class="vacancy-copy">
          <h2 id="vacancy-title"><span>急なキャンセルで</span><span>空いた時間を</span><span>そのままにしていませんか</span></h2>
          <p>予約が埋まっていたはずの時間も<br>ナウポンなら日時限定のクーポンに。<br>その時間に来店できるお客さまへ届けます。</p>
        </div>
        <!-- 空いた日時だけを掲載する仕組みを一枚の図で伝える。 -->
        <figure class="vacancy-visual" aria-label="15時の空き枠だけをクーポンとして掲載する例">
          <div class="vacancy-schedule">
            <p>お店の予約枠</p>
            <div><span>13:00</span><span>予約あり</span></div>
            <div class="vacancy-slot"><strong>15:00</strong><strong>キャンセル</strong></div>
            <div><span>16:30</span><span>予約あり</span></div>
          </div>
          <svg class="vacancy-arrow" viewBox="0 0 48 30" aria-hidden="true"><path d="M3 15h39M30 4l12 11-12 11"/></svg>
          <div class="vacancy-ticket">
            <span class="vacancy-ticket__label">空いた枠だけ掲載</span>
            <strong>15:00</strong>
            <span>整体 60分</span>
            <span class="vacancy-ticket__bottom">日時限定クーポン</span>
          </div>
        </figure>
      </div>
    </section>
    <section class="section-inner store-workspace store-detail" id="listing" aria-labelledby="store-listing-title">
      <div class="workspace-heading">
        <h2 id="store-listing-title">空いた時間に合わせて<br>掲載内容を決める</h2>
        <p>利用日時も価格もお店で設定。<br>写真や説明でサービスの魅力を伝えられます。</p>
      </div>
      <!-- タブと拡大表示はお客さま向けページと共通の操作にする。 -->
      <div data-demo-tabs>
        <div class="workspace-tabs" role="tablist" aria-label="店舗管理の機能" hidden>
          <button id="tab-create" type="button" role="tab" aria-controls="panel-create" aria-selected="true" tabindex="0">掲載内容を<br class="tab-mobile-break">つくる</button>
          <button id="tab-list" type="button" role="tab" aria-controls="panel-list" aria-selected="false" tabindex="-1">掲載状況を<br class="tab-mobile-break">確認する</button>
          <button id="tab-reuse" type="button" role="tab" aria-controls="panel-reuse" aria-selected="false" tabindex="-1">過去の内容を<br class="tab-mobile-break">再利用</button>
        </div>
        <div class="workspace-panel" id="panel-create" role="tabpanel" aria-labelledby="tab-create" tabindex="0">
          <figure class="workspace-screen">
            <figcaption>クーポン登録画面</figcaption>
            <a class="screen-image" href="/about/assets/demo/store-create.webp?v=20261117-2" data-screen-title="クーポン登録画面">
              <img src="/about/assets/demo/store-create.webp?v=20261117-2" alt="店舗・メニュー・料金・利用日時を入力するナウポンのクーポン登録画面" width="958" height="735" loading="lazy">
            </a>
            <a class="screen-expand" href="/about/assets/demo/store-create.webp?v=20261117-2" data-screen-title="クーポン登録画面">画面を拡大<svg viewBox="0 0 18 18" aria-hidden="true"><path d="M5 3h10v10M15 3 3 15"/></svg></a>
          </figure>
          <div class="workspace-points">
            <div><h3>日時と価格を指定</h3><p>空き枠に合わせてメニュー・利用日時・所要時間・料金を設定できます。</p></div>
            <div><h3>掲載期間も指定</h3><p>掲載を始める日時と購入の締め切りを、利用日時とは別に設定できます。</p></div>
            <div><h3>写真で魅力を伝える</h3><p>店舗やサービスの写真を最大5枚まで。説明と一緒に掲載できます。</p></div>
          </div>
        </div>
        <div class="workspace-panel" id="panel-list" role="tabpanel" aria-labelledby="tab-list" tabindex="0">
          <figure class="workspace-screen">
            <figcaption>クーポン一覧画面</figcaption>
            <a class="screen-image" href="/about/assets/demo/store-list.webp?v=20261117-2" data-screen-title="クーポン一覧画面">
              <img src="/about/assets/demo/store-list.webp?v=20261117-2" alt="店舗や掲載状態で絞り込みできるナウポンのクーポン一覧画面" width="1150" height="910" loading="lazy">
            </a>
            <a class="screen-expand" href="/about/assets/demo/store-list.webp?v=20261117-2" data-screen-title="クーポン一覧画面">画面を拡大<svg viewBox="0 0 18 18" aria-hidden="true"><path d="M5 3h10v10M15 3 3 15"/></svg></a>
          </figure>
          <div class="workspace-points">
            <div><h3>掲載の状態がわかる</h3><p>掲載予定・掲載中・終了・購入済みを一覧で確認できます。</p></div>
            <div><h3>必要なクーポンに絞る</h3><p>店舗名・メニュー名・分類・掲載状態で探せるので、件数が増えても確認しやすくなります。</p></div>
            <div><h3>内容は詳細画面で確認</h3><p>写真や料金、利用日時など、登録した内容をまとめて確認できます。</p></div>
          </div>
        </div>
        <div class="workspace-panel" id="panel-reuse" role="tabpanel" aria-labelledby="tab-reuse" tabindex="0">
          <figure class="workspace-screen">
            <figcaption>詳細画面からクーポンを再利用</figcaption>
            <a class="screen-image" href="/about/assets/demo/store-reuse.webp?v=20261117-2" data-screen-title="詳細画面からクーポンを再利用">
              <img src="/about/assets/demo/store-reuse.webp?v=20261117-2" alt="クーポンの掲載期間や写真、状態の下に再利用ボタンが表示されている詳細画面" width="1145" height="607" loading="lazy">
            </a>
            <a class="screen-expand" href="/about/assets/demo/store-reuse.webp?v=20261117-2" data-screen-title="詳細画面からクーポンを再利用">画面を拡大<svg viewBox="0 0 18 18" aria-hidden="true"><path d="M5 3h10v10M15 3 3 15"/></svg></a>
          </figure>
          <div class="workspace-points">
            <div><h3>説明を一から書かずに</h3><p>詳細画面の「このクーポンを再利用する」から、過去の説明や写真を引き継げます。</p></div>
            <div><h3>次の空き枠に合わせる</h3><p>利用日時・掲載期間・料金を見直して、新しいクーポンを作成できます。</p></div>
            <div><h3>おなじみのメニューにも</h3><p>繰り返し掲載するサービスは、以前の内容をもとに準備できます。</p></div>
          </div>
        </div>
        <p class="workspace-note">架空の店舗・クーポンを使った管理画面の例です。</p>
      </div>
    </section>
    <section id="pricing" aria-labelledby="store-pricing-title">
      <div class="store-pricing">
        <div class="section-inner store-detail store-detail-row">
          <div class="store-price-panel">
            <h2 id="store-pricing-title">料金とお支払い</h2>
            <p class="store-price-line">
              <span>月額利用料 <strong>0<small>円</small></strong></span>
              <span class="store-price-condition">ご利用は手数料のみ</span>
            </p>
            <p>手数料の詳細はお問い合わせください。</p>
          </div>
          <div>
            <h3 class="store-payment-heading">お客さまのお支払い先</h3>
            <dl class="store-payment">
              <div><dt>クーポン購入時</dt><dd><strong>予約料</strong><span class="store-payment-arrow" aria-hidden="true">→</span><span>オンラインでお支払い</span></dd></div>
              <div><dt>来店時</dt><dd><strong>サービス料金</strong><span class="store-payment-arrow" aria-hidden="true">→</span><span>お店で直接お支払い</span></dd></div>
            </dl>
            <p>予約料とサービス料金は別のお支払いです。</p>
          </div>
        </div>
      </div>
      <div class="section-inner store-readiness store-detail">
        <div>
          <h3 id="readiness-title">掲載の準備は<br>お店の情報から</h3>
          <p>アカウントの発行後に<br>店舗情報とクーポンを登録します。</p>
        </div>
        <dl class="readiness-list" aria-labelledby="readiness-title">
          <div><dt>店舗の情報</dt><dd>店舗名・所在地・最寄り駅など</dd></div>
          <div><dt>掲載するサービス</dt><dd>メニュー・料金・利用日時・説明</dd></div>
          <div><dt>お店や施術の写真</dt><dd>雰囲気やサービスが伝わるもの</dd></div>
        </dl>
      </div>
    </section>
    <section class="store-closing" id="store-closing" aria-labelledby="store-closing-title">
      <div class="section-inner">
        <div class="store-closing__ticket">
          <div class="store-closing__photo">
            <img src="/about/assets/consumer/salon-seats.jpg" alt="美容室の鏡の前に並ぶ空いたカットチェア" width="1050" height="700" loading="lazy" decoding="async">
          </div>
          <div class="store-closing__copy">
            <h2 id="store-closing-title">空いた予約枠から<br>掲載をはじめませんか</h2>
            <div class="store-intro__actions">
              <a class="store-intro__action" href="/site/contact">掲載について相談する<svg viewBox="0 0 28 24" aria-hidden="true"><path d="M2 12h23M16 3l9 9-9 9"/></svg></a>
            </div>
          </div>
        </div>
      </div>
    </section>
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

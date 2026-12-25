@if (app()->isProduction())
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-PE02F92YYG"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag() { dataLayer.push(arguments); }
        gtag('js', new Date());
        gtag('config', 'G-PE02F92YYG');
    </script>
@endif

{{-- 案内ページは各ページのメニューを渡し、本サイトはログイン状態に応じて表示する。 --}}
@php($isLanding = isset($slot))
@if ($isLanding)
    <a class="skip-link" href="#main">本文へ移動</a>
@else
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&amp;display=swap">
@endif
<header @class(['customer-header', 'customer-header--compact' => !empty($compactHeader)])>
    <div class="customer-header__bar">
        <a class="customer-header__brand"
           href="{{ $logoHref ?? route('top') }}"
           aria-label="{{ $logoLabel ?? 'ナウポン トップ' }}">
            <img src="{{ asset('assets/images/logo-nowpon.png') }}" width="716" height="182" alt="Nowpon">
        </a>
        @if ($isLanding)
            {{ $slot }}
        @elseif (empty($compactHeader))
        <nav class="customer-header__menu" aria-label="メインメニュー">
            @auth('web')
                <details>
                    <summary>会員メニュー</summary>
                    <div class="header-account-links">
                        <a href="{{ route('account.index') }}">会員情報（{{ Auth::guard('web')->user()->name }}）</a>
                        <a href="{{ route('purchaseHistory') }}">購入履歴</a>
                    </div>
                </details>
                <script>
                    // 会員メニューは外側のクリックや Escape キーでも閉じられる。
                    (() => {
                        const menu = document.querySelector('.customer-header nav details');

                        menu.addEventListener('keydown', event => {
                            if (event.key === 'Escape' && menu.open) {
                                event.preventDefault();
                                menu.open = false;
                                menu.querySelector('summary').focus();
                            }
                        });
                        document.addEventListener('click', event => {
                            if (menu.open && !menu.contains(event.target)) menu.open = false;
                        });
                    })();
                </script>
            @else
                {{-- トップ下部でも同じ会員登録・ログインのリンクを表示する。 --}}
                @section('guest-links')
                    <a class="site-button" href="{{ route('login') }}">ログイン</a>
                    <a class="site-button site-button--primary" href="{{ route('register') }}">新規会員登録</a>
                @show
            @endauth
        </nav>
        @endif
    </div>
</header>

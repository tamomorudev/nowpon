{{-- 案内ページでは使用しない欧文フォントは、会員サイトの共通ヘッダーで読み込む。 --}}
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700&amp;display=swap">
<header class="customer-header{{ !empty($compactHeader) ? ' customer-header--compact' : '' }}">
    <div class="customer-header__bar">
        <a class="customer-header__brand" href="{{ route('top') }}" aria-label="ナウポン トップ">
            <img src="{{ asset('assets/images/logo-nowpon.png') }}" width="716" height="182" alt="Nowpon">
        </a>
        @empty($compactHeader)
        <nav aria-label="メインメニュー">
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
        @endempty
    </div>
</header>

@extends('layouts.auth')
@section('title', 'ナウポンログイン')

@section('content')
@php($canRegister = Route::has('register'))
<main class="container auth login{{ $canRegister ? ' login--with-invite' : '' }}">
    <form class="login-form" method="POST" action="{{ route('login') }}" aria-labelledby="login-title">
        @csrf
        <h1 id="login-title">会員の方</h1>

        {{-- 再設定後の案内と認証エラーはフォーム全体に、入力エラーは該当欄に表示する。 --}}
        @if (session('status'))
            <div class="auth-alert" role="status">{{ session('status') }}</div>
        @endif
        @error('login_error')
            <div class="auth-alert" role="alert">{{ $message }}</div>
        @enderror

        <x-member-field name="email" label="メールアドレス" type="email" autocomplete="email"
                        placeholder="name@example.com" :autofocus="!$errors->any() && !session('status')" />
        <x-member-field name="password" label="パスワード" type="password" autocomplete="current-password" />

        <label class="login-remember">
            <input type="checkbox" name="remember" {{ old('remember') ? 'checked' : '' }}>
            ログイン情報を保持する
        </label>
        <button type="submit" class="site-button site-button--primary">ログイン</button>
    </form>

    @if (Route::has('password.request'))
        <div class="login-recovery">
            <a href="{{ route('password.request') }}">パスワードを忘れた方</a>
        </div>
    @endif

    @if ($canRegister)
        <section class="login-invite">
            <h2>初めての方</h2>
            <ul class="login-benefits">
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M19.5 9.6c0 5.2-7.5 12.1-7.5 12.1S4.5 14.8 4.5 9.6a7.5 7.5 0 1 1 15 0Z"/>
                        <circle cx="12" cy="9.6" r="2.7"/>
                    </svg>
                    <span><strong>マイエリアで検索</strong>近くのお店の空き枠をまとめて探せます</span>
                </li>
                <li>
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <g transform="rotate(-12 12 12)">
                            <path d="M2 5.5h20v4a2.5 2.5 0 0 0 0 5v4H2v-4a2.5 2.5 0 0 0 0-5Z"/>
                            <path d="M15 6v1.8m0 3.2v2m0 3.2V18M6.5 10h4m-4 4h3"/>
                        </g>
                    </svg>
                    <span><strong>クーポンを購入</strong>予定に合うクーポンをその場で購入できます</span>
                </li>
            </ul>
            <a class="site-button" href="{{ route('register') }}">新規会員登録（無料）</a>
        </section>
    @endif
</main>
@endsection

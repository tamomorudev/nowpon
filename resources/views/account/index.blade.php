@extends('layouts.auth', ['showMemberMenu' => true])
@section('title', 'マイページ')

@section('content')
<main class="container auth account">
    <div class="auth-heading">
        <h1>マイページ</h1>
        <a class="account-history" href="{{ route('purchaseHistory') }}">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M2 5h20v4.5a2.5 2.5 0 1 0 0 5V19H2v-4.5a2.5 2.5 0 1 0 0-5Z"/>
                <path d="M15 5v2m0 4v2m0 4v2m-9-9h5m-5 4h3"/>
            </svg>
            購入履歴
        </a>
    </div>

    @if (session('status'))
        <div class="auth-alert" role="status">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="auth-alert" role="alert">{{ session('error') }}</div>
    @endif

    <form method="POST" action="{{ route('account.update') }}">
        @csrf
        @method('PUT')

        <section>
            <div class="account-heading">
                <h2>基本情報</h2>
                <small><span class="required-mark">*</span> は必須項目</small>
            </div>
            <div class="account-fields account-basic">
                <x-member-field name="name" label="ユーザー名" :value="$user->name" autocomplete="name" maxlength="30" />
                <x-member-field name="nickname" label="ニックネーム" :value="$user->nickname" autocomplete="nickname" maxlength="30" />
                <x-member-field name="birth_date" label="生年月日" type="date" :value="$user->birth_date"
                                :max="now()->toDateString()" autocomplete="bday" />
                <x-member-field name="sex" label="性別" :value="$user->sex" :options="config('commons.sexs')" />
            </div>
        </section>

        <section>
            <h2>連絡先</h2>
            <x-member-field name="email" label="メールアドレス" type="email" :value="$user->email" autocomplete="email" maxlength="255" />
            <x-member-field name="phone_number" label="電話番号" type="tel" :value="$user->phone_number" autocomplete="tel" maxlength="13" />
        </section>

        <section>
            <h2>お住まい</h2>
            <div class="account-fields">
                <x-member-field name="postal_code" label="郵便番号" :value="$user->postal_code" autocomplete="postal-code" inputmode="numeric" />
                <x-member-field name="prefecture" label="都道府県" :value="$user->prefecture"
                                :options="config('commons.prefectures')" autocomplete="address-level1" />
            </div>
            <x-member-field name="city" label="市区町村" :value="$user->city" autocomplete="address-level2" maxlength="50" />
        </section>

        {{-- パスワードの入力エラーは開いた状態で表示する。 --}}
        <details class="account-password" @error('password') open @enderror>
            <summary>
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <rect x="4.5" y="10" width="15" height="11" rx="2"/>
                    <path d="M7.5 10V7a4.5 4.5 0 0 1 9 0v3M12 15v2"/>
                </svg>
                パスワードを変更する
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M12 5v14"/></svg>
            </summary>
            <x-member-field name="password" label="新しいパスワード" type="password" optional
                            minlength="8" autocomplete="new-password" placeholder="8文字以上"
                            hint="空欄のままなら現在のパスワードを使えます。変更後は再ログインが必要です。" />
        </details>

        <button type="submit" class="site-button site-button--primary">プロフィールを更新</button>
    </form>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="account-logout">
            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M10.5 3.5h-6a1.5 1.5 0 0 0-1.5 1.5v14a1.5 1.5 0 0 0 1.5 1.5h6M9 12h12m-4.5-4.5L21 12l-4.5 4.5"/>
            </svg>
            ログアウト
        </button>
    </form>
</main>
@endsection

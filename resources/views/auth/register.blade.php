@extends('layouts.auth')
@section('title', '新規会員登録')

@section('content')
<main class="container auth register">
    <div class="auth-heading">
        <h1>新規会員登録</h1>
        <small><span class="required-mark">*</span> は必須項目</small>
    </div>

    <form method="POST" action="{{ route('register') }}">
        @csrf
        <section>
            <h2>ログイン情報</h2>
            <x-member-field name="email" label="メールアドレス" type="email" autocomplete="email" maxlength="255" placeholder="name@example.com" />
            <x-member-field name="password" label="パスワード" type="password" autocomplete="new-password"
                            minlength="8" hint="8文字以上で入力してください。" />
            <x-member-field name="password_confirmation" id="password-confirm" label="パスワード（確認）"
                            type="password" autocomplete="new-password" />
        </section>

        <section>
            <h2>お客様情報</h2>
            <x-member-field name="name" label="氏名" autocomplete="name" maxlength="30" placeholder="山田 花子" />
            <x-member-field name="nickname" label="ニックネーム" autocomplete="nickname" maxlength="30" placeholder="はなこ" />
            <x-member-field name="birth_date" label="生年月日" type="date" autocomplete="bday" :max="now()->toDateString()" />
            <fieldset class="form-group" @error('sex') aria-invalid="true" aria-describedby="sex-error" @enderror>
                <legend class="form-label">性別</legend>
                <div class="form-radio-group">
                    @foreach (array_reverse(config('commons.sexs'), true) as $key => $label)
                        <label>
                            <input type="radio" name="sex" value="{{ $key }}" required {{ (string) old('sex', 1) === (string) $key ? 'checked' : '' }}>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                @error('sex') <div id="sex-error" class="invalid-feedback">{{ $message }}</div> @enderror
            </fieldset>
        </section>

        <section>
            <h2>お住まい・連絡先</h2>
            <x-member-field name="postal_code" label="郵便番号" autocomplete="postal-code" inputmode="numeric"
                            maxlength="7" placeholder="1500001" hint="ハイフンなしの7桁で入力してください。" />
            <x-member-field name="prefecture" label="都道府県" :options="config('commons.prefectures')" autocomplete="address-level1" />
            <x-member-field name="city" label="市区町村" autocomplete="address-level2" maxlength="50" placeholder="渋谷区" />
            <x-member-field name="phone_number" label="電話番号" type="tel" autocomplete="tel" maxlength="13"
                            placeholder="09012345678" hint="ハイフンは省略できます。" />
        </section>

        <p class="register-terms">
            <a href="{{ route('terms') }}" target="_blank" rel="noopener">利用規約</a>・<a href="{{ route('privacypolicy') }}" target="_blank" rel="noopener">プライバシーポリシー</a>
        </p>
        <button type="submit" class="site-button site-button--primary">会員登録する</button>
        <p class="register-login">すでに会員の方は <a href="{{ route('login') }}">ログイン</a></p>
    </form>
</main>
@endsection

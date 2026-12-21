@extends('layouts.auth')
@section('title', '新しいパスワードの設定 | ナウポン')

@section('content')
<main class="container auth password-reset">
    <h1>新しいパスワードの設定</h1>

    {{-- 無効なリンクは更新時にメール欄のエラーとして戻る。入力ミスの場合はフォームを残す。 --}}
    @if ($errors->first('email') === __('passwords.token') || $errors->has('token'))
        <div class="auth-alert" role="alert">{{ __('passwords.token') }}</div>
        <a class="site-button site-button--primary" href="{{ route('password.request') }}">再設定メールをもう一度依頼する</a>
    @else
        <form method="POST" action="{{ route('password.update') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <x-member-field name="email" label="メールアドレス" type="email" autocomplete="email"
                            placeholder="name@example.com" :value="$email ?? ''" />
            <x-member-field name="password" label="新しいパスワード" type="password" autocomplete="new-password"
                            minlength="8" hint="8文字以上で入力してください。" />
            <x-member-field name="password_confirmation" id="password-confirm" label="新しいパスワード（確認）"
                            type="password" autocomplete="new-password" />

            <p class="reset-note">変更後は<span>新しいパスワードでログインしてください。</span></p>
            <button type="submit" class="site-button site-button--primary">パスワードを再設定する</button>
        </form>
    @endif
</main>
@endsection

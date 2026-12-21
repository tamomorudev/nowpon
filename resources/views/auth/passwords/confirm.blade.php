@extends('layouts.auth', ['showMemberMenu' => true])
@section('title', 'パスワードの確認 | ナウポン')

@section('content')
<main class="container auth password-reset">
    <h1>パスワードの確認</h1>
    <p class="reset-intro">ご本人の確認のため、<span>現在のパスワードを入力してください。</span></p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <x-member-field name="password" label="パスワード" type="password" autocomplete="current-password" />
        <button type="submit" class="site-button site-button--primary">確認する</button>
    </form>
    @if (Route::has('password.request'))
        <div class="login-recovery">
            <a href="{{ route('password.request') }}">パスワードを忘れた方</a>
        </div>
    @endif
</main>
@endsection

@extends('layouts.auth')
@section('title', 'パスワードの再設定 | ナウポン')

@section('content')
<main class="container auth password-reset">
    <h1>パスワードの再設定</h1>

    @if (session('status'))
        <div class="auth-alert" role="status">
            {{ session('status') }}<br>
            メール内のリンクから新しいパスワードを設定してください。
        </div>
    @else
        <p class="reset-intro">ご登録のメールアドレスに<span>再設定用のリンクをお送りします。</span></p>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <x-member-field name="email" label="メールアドレス" type="email" autocomplete="email"
                        placeholder="name@example.com" described-by="email-delivery-note" />

        {{-- 送信前に受信設定を確認できるよう、メール設定の送信元を表示する。 --}}
        <div id="email-delivery-note" class="reset-note">
            <p><strong>{{ config('mail.from.address') }}</strong> からのメールを<wbr><span>受信できるように設定してください。</span></p>
            <p>届かない場合は<span>迷惑メールフォルダもご確認ください。</span></p>
        </div>
        <button type="submit" class="site-button site-button--primary">
            {{ session('status') ? '再設定メールを再送する' : '再設定メールを送信する' }}
        </button>
    </form>
</main>
@endsection

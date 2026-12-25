@extends('layouts.auth', ['showMemberMenu' => true])
@section('title', 'お問い合わせ | ナウポン')
@section('meta')
    <meta name="description" content="ナウポンのお問い合わせ窓口です。クーポンの利用に関するご質問や店舗からの掲載相談を受け付けています。">
    <link rel="canonical" href="{{ route('contact') }}">
@endsection

@section('content')
<main class="container auth contact">
    <div class="auth-heading">
        <h1>お問い合わせ</h1>
        @unless (session('contact_status'))
            <small><span class="required-mark">*</span> は必須項目</small>
        @endunless
    </div>

    @if (session('contact_status'))
        <p id="contact-status" class="auth-alert" role="status" tabindex="-1" autofocus>{{ session('contact_status') }}</p>
    @else
        <p class="contact-intro">ナウポンに関するご質問やご意見、<span>不具合のご報告をお送りください。</span></p>
        @if (session('contact_error'))
            <p class="auth-alert" role="alert" tabindex="-1" autofocus>{{ session('contact_error') }}</p>
        @endif

        <form id="contact-form" method="POST" action="{{ route('contact.submit') }}">
            @csrf
            <x-member-field name="name" id="contact-name" label="お名前" autocomplete="name"
                            maxlength="100" enterkeyhint="next" placeholder="山田 花子" />
            <x-member-field name="email" id="contact-email" label="メールアドレス" type="email"
                            autocomplete="email" inputmode="email" maxlength="255" enterkeyhint="next"
                            placeholder="name@example.com" hint="担当者からの返信に使用します。" />
            <x-member-field name="inquiry_type" id="contact-type" label="お問い合わせ種別"
                            :options="$inquiryTypes" :optional="true" />
            <x-member-field name="message" id="contact-message" label="お問い合わせ内容"
                            type="textarea" rows="6" maxlength="5000" />
            <button type="submit" class="site-button site-button--primary">送信する</button>
        </form>
    @endif

    <p class="contact-back"><a href="{{ route('top') }}">トップページへ戻る</a></p>
</main>
@endsection

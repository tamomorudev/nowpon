<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <title>{{ $title }} | ナウポン</title>
    <style>
        .error-section {
            text-align: center;
            padding: 60px 20px 80px;
        }
        .error-code {
            /* 狭い画面でもエラー表示を本文の幅に収める。 */
            font-size: clamp(72px, 24vw, 120px);
            font-weight: bold;
            color: #f9e98f;
            line-height: 1;
            margin: 0;
            letter-spacing: -4px;
        }
        .error-border {
            width: 60px;
            height: 4px;
            background: #d2a679;
            border-radius: 2px;
            margin: 16px auto 24px;
        }
        .error-title {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            margin-bottom: 16px;
        }
        .error-message {
            font-size: 14px;
            color: #888;
            line-height: 2;
            margin-bottom: 40px;
        }
        .error-back-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            max-width: 100%;
            min-height: 44px;
            background-color: #d2a679;
            color: #fff;
            font-weight: bold;
            font-size: 16px;
            /* 画面幅に応じて余白を減らし、戻る操作を押しやすく保つ。 */
            padding: 12px clamp(16px, 5vw, 48px);
            border-radius: 9999px;
            text-decoration: none;
            transition: opacity 0.2s;
        }
        .error-back-button:hover {
            opacity: 0.75;
        }
        .error-sub-links {
            margin-top: 24px;
            display: flex;
            justify-content: center;
            gap: 24px;
            flex-wrap: wrap;
        }
        .error-sub-links a {
            font-size: 13px;
            color: #b08968;
            text-decoration: underline;
        }
    </style>
</head>
<body>
@include('layouts.header')
<div class="container">
    <div class="error-section">
        <p class="error-code">{{ $code }}</p>
        <div class="error-border"></div>
        <p class="error-title">{{ $heading }}</p>
        <p class="error-message">@yield('message')</p>
        <a href="{{ route('top') }}" class="error-back-button">トップページへ戻る</a>
        <div class="error-sub-links">
            <a href="{{ route('contact') }}">お問い合わせ</a>
        </div>
    </div>
</div>
@include('layouts.footer')
</body>
</html>

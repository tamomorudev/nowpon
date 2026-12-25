<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="ナウポンの利用規約です。会員登録やアカウント管理、クーポンの利用条件、禁止事項をご確認ください。">
    <link rel="canonical" href="{{ route('terms') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/content-page.css') }}">
    <title>利用規約 | ナウポン</title>
</head>
<body>
@include('layouts.header')
<main class="container terms-page">
    <h1>利用規約</h1>
    <section>
        <h2><span>第1条</span>本規約の適用</h2>
        <p>
            本利用規約（以下「本規約」といいます。）は、ナウポン（以下「当社」といいます。）が運営する
            クーポンサービス「ナウポン」（以下「本サービス」といいます。）の利用条件を定めるものです。
            本サービスを利用するすべてのユーザー（以下「ユーザー」といいます。）に適用されます。
        </p>
    </section>

    <section>
        <h2><span>第2条</span>利用登録</h2>
        <p>本サービスの利用を希望する者は、当社が定める方法により利用登録を行うものとします。</p>
        <p>当社は、以下のいずれかに該当する場合、登録を拒否することがあります。</p>
        <ol>
            <li>虚偽の情報を提出した場合</li>
            <li>過去に本規約違反等により利用停止処分を受けた場合</li>
            <li>その他、当社が不適切と判断した場合</li>
        </ol>
    </section>

    <section>
        <h2><span>第3条</span>アカウント管理</h2>
        <p>
            ユーザーは、アカウント情報（メールアドレス・パスワード等）を自己の責任で管理するものとします。
            第三者による不正利用により損害が生じた場合でも、当社は一切責任を負いません。
        </p>
    </section>

    <section>
        <h2><span>第4条</span>禁止事項</h2>
        <p>ユーザーは、以下の行為を行ってはなりません。</p>
        <ol>
            <li>法令または公序良俗に反する行為</li>
            <li>虚偽情報の登録、なりすまし行為</li>
            <li>クーポンの転売、譲渡、共有</li>
            <li>本サービスの運営を妨害する行為</li>
            <li>不正アクセス、システム解析、リバースエンジニアリング</li>
            <li>その他、当社が不適切と判断する行為</li>
        </ol>
    </section>

    <section>
        <h2><span>第5条</span>クーポンの利用</h2>
        <p>
            本サービスで提供されるクーポンは、対象店舗が指定する条件の範囲でのみ利用できます。
            クーポン利用後の返金や再発行はできません。
        </p>
    </section>

    <section>
        <h2><span>第6条</span>サービス内容の変更・停止</h2>
        <p>
            当社は、ユーザーへの事前通知なくサービス内容の変更・中断・終了を行う場合があります。
            これによりユーザーに損害が発生しても、当社は責任を負いません。
        </p>
    </section>

    <section>
        <h2><span>第7条</span>免責事項</h2>
        <p>
            本サービスに関して発生したユーザーの損害について、当社は一切の責任を負いません。
            また、加盟店舗が提供するサービス内容についても責任を負いません。
        </p>
    </section>

    <section>
        <h2><span>第8条</span>利用規約の変更</h2>
        <p>
            当社は、必要と判断した場合、本規約を変更することがあります。
            変更後の規約は、本サービス上に掲載された時点で効力を生じます。
        </p>
    </section>

    <p class="terms-signature">制定日：<time datetime="2025-11-01">2025年11月1日</time><br>ナウポン</p>
    <p class="terms-back"><a href="{{ route('top') }}">トップページへ戻る</a></p>
</main>
@include('layouts.footer')
</body>
</html>

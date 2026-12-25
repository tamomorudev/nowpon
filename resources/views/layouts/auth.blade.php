<!DOCTYPE html>
<html lang="ja">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    @section('meta')
        <meta name="robots" content="noindex">
    @show
    <link rel="stylesheet" href="{{ versionedAsset('css/site/common.css') }}">
    <link rel="stylesheet" href="{{ versionedAsset('css/site/auth.css') }}">
    <title>@yield('title')</title>
</head>
<body>
@include('layouts.header', ['compactHeader' => !($showMemberMenu ?? false)])

@yield('content')

@include('layouts.footer')
<script src="{{ versionedAsset('js/site/auth.js') }}"></script>
</body>
</html>

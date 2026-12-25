@extends('layouts.error', [
    'title' => 'ページが見つかりません',
    'code' => '404',
    'heading' => 'ページが見つかりませんでした',
])

@section('message')
    お探しのページは存在しないか、移動・削除された可能性があります。<br>
    URLをご確認いただくか、トップページからお探しください。
@endsection

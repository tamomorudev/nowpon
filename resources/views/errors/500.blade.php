@extends('layouts.error', [
    'title' => 'システムエラー',
    'code' => 'Error',
    'heading' => 'システムエラーが発生しました',
])

@section('message')
    大変申し訳ありません。<br>
    しばらく時間をおいてから再度お試しください。<br>
    問題が解決しない場合は、お手数ですがお問い合わせください。
@endsection

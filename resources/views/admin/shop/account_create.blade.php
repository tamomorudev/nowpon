@extends('layouts.admin.app', ['authgroup'=>'admin_user'])

@section('title')
店舗作成
@endsection

@section('content')

    <!-- Begin Page Content -->
    <div class="container-fluid">

        <!-- Page Heading -->
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">初回店舗ユーザー作成</h1>
        </div>

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <strong>入力値に誤りがあります。</strong>
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="close" data-dismiss="alert" aria-label="">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
        @endif

        <form class="user" method="POST" action="{{ route('admin.account.create') }}">
            @csrf
            <div class="form-group">
                <label for="user_id" class="col-md-4 col-form-label text-md-end">ユーザーID(半角英数字・記号)<span class="text-danger">*</span></label>
                <div class="col-sm-10 mb-3 mb-sm-0">
                    <input type="text" class="form-control @error('user_id') is-invalid @enderror" name="user_id" value="{{ old('user_id') }}" maxlength="50" required autocomplete="username" aria-describedby="user_id-help"
                        placeholder="">
                    <small id="user_id-help" class="form-text text-muted">ログインに使用するIDです。</small>
                    @error('user_id')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>
            <div class="form-group">
                <label for="name" class="col-md-4 col-form-label text-md-end">ユーザー名(20文字以内)<span class="text-danger">*</span></label>
                <div class="col-sm-10 mb-3 mb-sm-0">
                    <input type="text" class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" maxlength="20" required autocomplete="username" aria-describedby="name-help"
                        placeholder="">
                    <small id="name-help" class="form-text text-muted">管理画面上で表示されるユーザー名です。</small>
                    @error('name')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>
            <div class="form-group">
                <label for="name" class="col-md-4 col-form-label text-md-end">メールアドレス(任意)</label>
                <div class="col-sm-6 mb-3 mb-sm-0">
                    <input type="text" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="">
                    @error('email')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>
            <div class="form-group">
                <label for="name" class="col-md-4 col-form-label text-md-end">初期パスワード</label>
                <div class="col-sm-10 mb-3 mb-sm-0">
                    <input type="password" class="form-control @error('password') is-invalid @enderror" name="password" maxlength="100" minlength="10" autocomplete="new-password" aria-describedby="password-help"
                        placeholder="">
                    <small id="password-help" class="form-text text-muted">10〜100文字で入力してください。</small>
                    @error('password')
                        <span class="invalid-feedback" role="alert">
                            <strong>{{ $message }}</strong>
                        </span>
                    @enderror
                </div>
            </div>
            <div class="form-group row"style="margin-left:10px">
                <div class="col-sm-3 mb-3 mb-sm-0">
                    <input type="submit" class="form-control btn btn-success btn-block" id="" placeholder="" value="登録">
                </div>
            </div>
        </form>

    </div>
@endsection

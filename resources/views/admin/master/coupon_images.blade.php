@extends('layouts.admin.app', ['authgroup'=>'admin_user'])

@section('title')
クーポン画像一覧
@endsection

@section('content')

    <!-- Begin Page Content -->
    <div class="container-fluid">

        <!-- Page Heading -->
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">クーポン画像一覧</h1>
        </div>

        <!-- Search Form -->
        <div class="card shadow mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.master.coupon_images') }}">

                    <div class="form-row">

                        <div class="col-md-3 mb-3">
                            <label for="coupon_code">クーポンコード</label>
                            <input type="text" name="coupon_code" id="coupon_code"
                                value="{{ request('coupon_code') }}"
                                class="form-control">
                        </div>

                        <div class="col-md-3 mb-3">
                            <label for="company_id">企業ID</label>
                            <input type="text" name="company_id" id="company_id"
                                value="{{ request('company_id') }}"
                                class="form-control">
                        </div>

                    </div>

                    <div class="form-row mt-2">
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-primary btn-block">検索</button>
                        </div>
                        <div class="col-md-2">
                            <a href="{{ route('admin.master.coupon_images') }}" class="btn btn-secondary btn-block">クリア</a>
                        </div>
                    </div>

                </form>
            </div>
        </div>

        <div class="card shadow mb-4">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                        <thead>
                            <tr>
                                <th>クーポンコード</th>
                                <th>クーポン名</th>
                                <th>企業ID</th>
                                <th>画像</th>
                            </tr>
                        </thead>

                        @php
                            $imageColumns = ['img_url', 'img_url_2', 'img_url_3', 'img_url_4', 'img_url_5'];
                        @endphp

                        <tbody>
                            @foreach($coupons as $coupon)
                            <tr>
                                <td>{{$coupon->coupon_code}}</td>
                                <td>{{$coupon->coupon_name}}</td>
                                <td>{{$coupon->company_id}}</td>
                                <td>
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 12px;">
                                        @foreach($imageColumns as $col)
                                            @if(!empty($coupon->$col))
                                                <div class="text-center border p-2 rounded">
                                                    <img width="50" height="50" src="{{ asset('assets/images/' . $coupon->$col) }}" alt="{{ $col }}">
                                                    <form method="POST" action="{{ route('admin.master.coupon_images_delete') }}" class="mt-1" onsubmit="return confirm('この画像を削除しますか？');">
                                                        @csrf
                                                        <input type="hidden" name="d_type" value="coupon">
                                                        <input type="hidden" name="id" value="{{ $coupon->id }}">
                                                        <input type="hidden" name="img_column" value="{{ $col }}">
                                                        <button type="submit" class="btn btn-danger btn-sm btn-block">削除</button>
                                                    </form>
                                                </div>
                                            @endif
                                        @endforeach
                                    </div>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <div>
                {{ $coupons->links('pagination::bootstrap-4') }}
            </div>
            <div class="text-muted">
                全 {{ $coupons->total() }} 件中 
                {{ $coupons->firstItem() }} - {{ $coupons->lastItem() }} 件を表示
            </div>
        </div>
    </div>
@endsection

@extends('layouts.admin.app', ['authgroup'=>'admin_user'])

@section('title')
店舗画像一覧
@endsection

@section('content')

    <!-- Begin Page Content -->
    <div class="container-fluid">

        <!-- Page Heading -->
        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">店舗画像一覧</h1>
        </div>

        <!-- Search Form -->
        <div class="card shadow mb-4">
            <div class="card-body">
                <form method="GET" action="{{ route('admin.master.store_images') }}">

                    <div class="form-row">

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
                            <a href="{{ route('admin.master.store_images') }}" class="btn btn-secondary btn-block">クリア</a>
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
                                <th>店舗名</th>
                                <th>企業ID</th>
                                <th>画像</th>
                                <th>削除</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stores as $store)
                            <tr>
                                <td>{{$store->store_name}}</td>
                                <td>{{$store->company_id}}</td>
                                <td>
                                    @if($store->image)
                                        <img width="50" height="50" src="{{ asset('/assets/images/'. $store->image) }}" >
                                    @endif
                                </td>
                                <td>
                                    <form method="POST" action="{{ route('admin.master.store_images_delete') }}" onsubmit="return confirm('この画像を削除しますか？');">
                                        @csrf
                                        <div>
                                            <input type="hidden" name="d_type" value="store">
                                            <input type="hidden" name="id" value="{{ $store->id }}">
                                            <input type="submit" class="form-control btn btn-danger btn-block" value="削除">
                                        </div>
                                    </form>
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
                {{ $stores->links('pagination::bootstrap-4') }}
            </div>
            <div class="text-muted">
                全 {{ $stores->total() }} 件中 
                {{ $stores->firstItem() }} - {{ $stores->lastItem() }} 件を表示
            </div>
        </div>
    </div>
@endsection

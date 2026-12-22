@extends('layouts.store.app', ['authgroup'=>'store_user'])

@section('title')
{{ $editing ? 'クーポン編集' : 'クーポン作成' }}
@endsection

@section('content')

    @php
        $minimum = \App\Models\Coupons::minimumStorePrice();
        $rate = \App\Models\Coupons::RESERVATION_PERCENT;
        // datetime-local は分単位で送信する。保存済みの終了秒（:59）は表示に持ち込まない。
        $dateValue = static function ($value) {
            return $value ? \Carbon\Carbon::parse($value)->format('Y-m-d\TH:i') : '';
        };
    @endphp
    <div class="container-fluid">

        <div class="d-sm-flex align-items-center justify-content-between mb-4">
            <h1 class="h3 mb-0 text-gray-800">{{ $editing ? 'クーポン編集' : 'クーポン登録' }}</h1>
        </div>

        @if (isset($stores) && count($stores) > 0)

            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>クーポンを保存できませんでした。</strong>
                    <ul class="mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="close" data-dismiss="alert" aria-label="閉じる">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
            @endif

            <form class="user" method="POST" action="{{ route($editing ? 'store.coupon.edit' : 'store.coupon.create') }}" enctype="multipart/form-data">
                @csrf
                @if ($editing)
                    <input type="hidden" name="p_type" value="edit">
                    <input type="hidden" name="ci" value="{{ $coupon->id }}">
                @elseif ($coupon->id)
                    <input type="hidden" name="image_re" value="{{ $coupon->id }}">
                @endif
                <div class="form-group">
                    <label for="store_name" class="col-md-4 col-form-label text-md-end">店舗<span class="text-danger">*</span></label>
                    <div class="col-sm-6 mb-3 mb-sm-0">
                        <select name="store_name" id="store_name" class="form-control">
                            @foreach($stores as $store)
                                <option value="{{ $store->id }}"
                                    {{ old('store_name', $coupon->store_id ?? '') == $store->id ? 'selected' : '' }}>
                                    {{ $store->store_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="coupon_name" class="col-md-4 col-form-label text-md-end">クーポン名<span class="text-danger">*</span></label>
                    <div class="col-sm-10 mb-3 mb-sm-0">
                        <input type="text" class="form-control @error('coupon_name') is-invalid @enderror" name="coupon_name" id="coupon_name"
                               value="{{ old('coupon_name', $coupon->coupon_name ?? '') }}">
                        @error('coupon_name')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label for="price" class="col-md-4 col-form-label text-md-end">定価<span class="text-danger">*</span></label>
                    <div class="col-sm-3 mb-3 mb-sm-0">
                        <input type="number" class="form-control @error('price') is-invalid @enderror" name="price" id="price"
                               value="{{ old('price', $coupon->price) }}" required min="{{ $minimum }}" max="2147483647" step="1" placeholder="価格を入力してください">
                        @error('price')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label for="store_pay_price" class="col-md-4 col-form-label text-md-end">店舗支払金額<span class="text-danger">*</span></label>
                    <div class="col-sm-3 mb-3 mb-sm-0">
                        <input type="number" class="form-control @error('store_pay_price') is-invalid @enderror" name="store_pay_price" id="store_pay_price"
                               value="{{ old('store_pay_price', $coupon->store_pay_price) }}" required min="{{ $minimum }}" max="2147483647" step="1" placeholder="店舗支払金額を入力してください">
                        <small class="form-text text-muted">店舗支払金額は{{ $minimum }}円以上、定価以下で入力してください。</small>
                        @error('store_pay_price')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="form-group pl-2" aria-live="polite">
                    <div class="col-form-label">クーポン掲載額：<span class="text-danger" id="coupon_commit">—</span></div>
                    <div id="coupon_breakdown"></div>
                </div>
                <div class="form-group">
                    <label for="cource_time" class="col-md-4 col-form-label text-md-end">コース時間(分)<span class="text-danger">*</span></label>
                    <div class="col-sm-3 mb-3 mb-sm-0">
                        <input type="number" class="form-control @error('cource_time') is-invalid @enderror" name="cource_time" id="cource_time"
                            required min="{{ $minMinutes }}" value="{{ old('cource_time', $coupon->cource_time) }}">
                        @error('cource_time')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label for="cource_start" class="col-md-4 col-form-label text-md-end">コース開始時間<span class="text-danger">*</span></label>
                    <div class="col-sm-3 mb-3 mb-sm-0">
                        <input type="datetime-local" class="form-control @error('cource_start') is-invalid @enderror" id="cource_start" name="cource_start" value="{{ old('cource_start', $dateValue($coupon->cource_start)) }}">
                        @error('cource_start')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label for="detail" class="col-md-4 col-form-label text-md-end">説明<span class="text-danger">*</span></label>
                    <div class="col-sm-10 mb-3 mb-sm-0">
                        <textarea class="form-control @error('detail') is-invalid @enderror" rows="10" cols="60" name="detail" id="detail">{{ old('detail', $coupon->detail) }}</textarea>
                        @error('detail')
                            <span class="invalid-feedback" role="alert">
                                <strong>{{ $message }}</strong>
                            </span>
                        @enderror
                    </div>
                </div>
                <div class="form-group">
                    <label for="start_date" class="col-md-4 col-form-label text-md-end">掲載期間<span class="text-danger">*</span></label>
                    <div class="row" style="margin-left:0px">
                        <div class="col-sm-3 mb-3 mb-sm-0">
                            <input type="datetime-local" class="form-control @error('start_date') is-invalid @enderror" id="start_date" name="start_date" value="{{ old('start_date', $dateValue($coupon->expire_start_date)) }}">
                            @error('start_date')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                        ～
                        <div class="col-sm-3">
                            <input type="datetime-local" class="form-control @error('end_date') is-invalid @enderror" id="end_date" aria-label="掲載終了日時" name="end_date" value="{{ old('end_date', $dateValue($coupon->expire_end_date)) }}">
                            @error('end_date')
                                <span class="invalid-feedback" role="alert">
                                    <strong>{{ $message }}</strong>
                                </span>
                            @enderror
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label for="category" class="col-md-4 col-form-label text-md-end">クーポン分類</label>
                    <div class="col-sm-6 mb-3 mb-sm-0">
                        <select name="category" id="category" class="form-control">
                            <option value="0"
                                {{ old('category', $coupon->category_id ?? '') == 0 ? 'selected' : '' }}>
                            </option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}"
                                    {{ old('category', $coupon->category_id ?? '') == $category->id ? 'selected' : '' }}>
                                    {{ $category->category_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label for="images" class="col-md-4 col-form-label text-md-end">クーポン画像</label>
                    <div class="col-sm-10 mb-3 mb-sm-3">
                        @foreach (\App\Models\Coupons::imageInputs() as $input => $field)
                            @php $currentImage = $coupon->{$field}; @endphp
                            <div class="coupon-image-slot" style="display:flex;gap:12px;align-items:center;margin-bottom:12px;flex-wrap:wrap;">
                                <label for="{{ $input }}" style="width:56px;font-weight:bold;">画像{{ $loop->iteration }}</label>
                                @if($currentImage)
                                    <div class="coupon-image-preview-wrap" style="position:relative;width:96px;height:96px;">
                                        <img width="96" height="96" src="{{ asset('/assets/images/'. $currentImage) }}" style="object-fit:cover;border-radius:4px;border:1px solid #ddd;">
                                        <button type="button" class="coupon-image-remove" style="position:absolute;top:-8px;right:-8px;width:22px;height:22px;border-radius:50%;border:1px solid #dc3545;background:#fff;color:#dc3545;font-weight:bold;line-height:18px;padding:0;">&times;</button>
                                    </div>
                                    <label style="display:none;">
                                        <input type="checkbox" class="coupon-image-delete" name="delete_images[]" value="{{ $field }}">
                                        この画像を使わない
                                    </label>
                                @else
                                    <div style="width:96px;height:96px;border:1px dashed #ccc;border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:12px;color:#777;">未登録</div>
                                @endif
                                <input type="file" class="form-control coupon-image-input" id="{{ $input }}" name="{{ $input }}" accept="image/*" style="max-width:360px;">
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="form-group row" style="margin-left:10px">
                    <div class="col-sm-3 mb-3 mb-sm-0">
                        <input type="submit" class="form-control btn btn-success btn-block" value="{{ $editing ? '更新する' : '登録する' }}">
                    </div>
                </div>
            </form>
        @else
            <div class="d-sm-flex align-items-center justify-content-between mb-4">店舗登録を行ってください</div>
        @endif
    </div>

    <script>
        $(function() {
            // 金額の初期値と入力エラー時の値はフォームから直接読み取る。
            const price = document.getElementById('price');
            const storePrice = document.getElementById('store_pay_price');
            if (!price || !storePrice) return;

            function updateCouponCommit() {
                const amount = storePrice.valueAsNumber;
                const abovePrice = amount > price.valueAsNumber;
                storePrice.setCustomValidity(abovePrice ? '店舗支払金額は定価以下にしてください。' : '');
                const valid = price.validity.valid && storePrice.validity.valid;
                const rate = {{ $rate }};
                const fee = Math.round(amount * rate / 100);
                $('#coupon_commit').text(valid ? (amount + fee) + '円' : '—');
                $('#coupon_breakdown').text(valid ? '（店舗支払金額 ' + amount + '円 ＋ 予約料' + rate + '% ' + fee + '円）' : '');
            }
            $(price).add(storePrice).on('input change', updateCouponCommit);
            updateCouponCommit();

            // 画像の差し替え・削除は登録と編集の両方で同じ操作にする。
            $('.coupon-image-input').on('change', function() {
                const file = this.files && this.files[0];
                if (!file || !file.type.startsWith('image/')) {
                    return;
                }

                const slot = $(this).closest('.coupon-image-slot');
                slot.find('.coupon-image-delete').prop('checked', false);
                slot.find('.coupon-image-remove').css({
                    background: '#fff',
                    color: '#dc3545'
                });

                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = $('<div>', {
                        class: 'coupon-image-preview-wrap'
                    }).css({
                        position: 'relative',
                        width: '96px',
                        height: '96px'
                    }).append($('<img>', {
                        src: e.target.result,
                        width: 96,
                        height: 96
                    }).css({
                        objectFit: 'cover',
                        borderRadius: '4px',
                        border: '1px solid #ddd',
                        opacity: 1
                    })).append($('<button>', {
                        type: 'button',
                        class: 'coupon-image-remove',
                        html: '&times;'
                    }).css({
                        position: 'absolute',
                        top: '-8px',
                        right: '-8px',
                        width: '22px',
                        height: '22px',
                        borderRadius: '50%',
                        border: '1px solid #dc3545',
                        background: '#fff',
                        color: '#dc3545',
                        fontWeight: 'bold',
                        lineHeight: '18px',
                        padding: 0
                    }));

                    slot.children().eq(1).replaceWith(preview);
                };
                reader.readAsDataURL(file);
            });

            $(document).on('click', '.coupon-image-remove', function() {
                const slot = $(this).closest('.coupon-image-slot');
                const checkbox = slot.find('.coupon-image-delete');
                checkbox.prop('checked', true);
                slot.find('.coupon-image-input').val('');

                const emptyPreview = $('<div>')
                    .text('未登録')
                    .css({
                        width: '96px',
                        height: '96px',
                        border: '1px dashed #ccc',
                        borderRadius: '4px',
                        display: 'flex',
                        alignItems: 'center',
                        justifyContent: 'center',
                        fontSize: '12px',
                        color: '#777'
                    });

                slot.children().eq(1).replaceWith(emptyPreview);
            });
        });
    </script>
@endsection

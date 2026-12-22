@php
    $start = $coupon->use_at;
    $end = $coupon->sales_end;
    $photo = $coupon->photo;
    $access = $coupon->stationAccessFor($detailParams['station_line'] ?? null, $detailParams['station'] ?? null);
    $total = number_format($coupon->customer_total);
@endphp
<a class="coupon-result" href="{{ route('coupondetail', $detailParams) }}">
    {{-- スマホでは日時と写真をひとまとめにし、メニューが長い場合も写真の比率を保つ。 --}}
    <span class="row-schedule">
        <span class="slot-time">
            @if ($start)
                <time datetime="{{ $start->toIso8601String() }}">
                    <small>{{ $start->format('n/j') }}<span>{{ $start->locale('ja')->isoFormat('(ddd)') }}</span></small>
                    <strong>{{ $start->format('H:i') }}</strong>
                </time>
            @else
                <small>日時未指定</small>
            @endif
        </span>
        <span class="row-picture">
            @if ($photo)
                <img src="{{ $photo }}" alt="{{ config('commons.genre')[$coupon->genre ?? null] ?? '' }}" loading="lazy">
            @else
                <span>画像準備中</span>
            @endif
        </span>
    </span>
    <span class="row-shop">
        @if ($access)
            <small>{{ $access }}</small>
        @endif
        <strong>{{ $coupon->store_name }}</strong>
    </span>
    <span class="row-service">
        <span class="service-name">{{ $coupon->coupon_name }} @if ($duration = $coupon->duration_label)<span class="duration">{{ $duration }}</span>@endif</span>
        <span class="row-amount">
            <strong class="row-price" aria-label="利用総額 {{ $total }}円">¥{{ $total }}</strong>
            @if ($coupon->discount_rate > 0)
                <span class="comparison"><s title="通常価格">¥{{ number_format($coupon->regular_total) }}</s> <b>{{ $coupon->discount_rate }}%OFF</b></span>
            @endif
        </span>
    </span>
    <span class="row-deadline">
        <small>購入期限</small>
        <time datetime="{{ $end->toIso8601String() }}">{{ $end->isToday() ? '本日' : $end->format('n/j') }} {{ $end->format('H:i') }}</time>
    </span>
    <span class="row-arrow" aria-hidden="true">›</span>
</a>

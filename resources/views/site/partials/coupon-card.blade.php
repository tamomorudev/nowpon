@php
    $start = $coupon->use_at;
    $end = $coupon->sales_end;
    $photo = $coupon->photo;
@endphp
<a class="slot" href="{{ route('coupondetail', ['cid' => $coupon->coupon_code]) }}">
    <span class="slot-picture">
        @if ($photo)
            <img class="slot-photo" src="{{ $photo }}" alt="" loading="lazy">
        @else
            <span class="photo-placeholder">画像準備中</span>
        @endif
        @if ($showPr ?? false)
            <small class="pr">PR</small>
        @endif
        <span class="slot-use">
            <svg viewBox="0 0 24 24" width="21" height="21" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" role="img" aria-label="利用日時">
                <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18"/>
            </svg>
            @if ($start)
                <time datetime="{{ $start->toIso8601String() }}">{{ $start->locale('ja')->isoFormat('M/D(ddd)') }} <strong>{{ $start->format('H:i') }}</strong></time>
            @else
                <span>利用日時は店舗にご確認ください</span>
            @endif
        </span>
    </span>
    <span class="slot-body">
        <strong class="service">{{ $coupon->coupon_name }} @if ($duration = $coupon->duration_label)<span class="duration">{{ $duration }}</span>@endif</strong>
        <span class="shop">
            @if ($genreLabel ?? null){{ $genreLabel }} / @endif{{ $coupon->store_name }}
            @if ($coupon->station_access)
                <span class="place">
                    <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M12 22C10 19.5 4 13.5 4 9a8 8 0 1 1 16 0c0 4.5-6 10.5-8 13Zm0-10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/></svg>
                    {{ $coupon->station_access }}
                </span>
            @endif
        </span>
    </span>
    @include('site.partials.coupon-price')
    <span class="cutoff">
        <time datetime="{{ $end->toIso8601String() }}">
            <svg viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9.5"/><path d="M12 6.5V12l3.5 2"/></svg>
            購入期限 {{ $end->format('n/j H:i') }}まで
        </time>
        <span class="remaining">{{ $coupon->remaining_minute }}</span>
    </span>
</a>

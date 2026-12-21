<span class="slot-terms">
    <span class="slot-cost">
        <span class="use-label">利用総額</span>
        <span class="price">¥{{ number_format($coupon->customer_total) }}</span>
        @if ($coupon->discount_rate > 0)
            <del>通常 {{ number_format($coupon->regular_total) }}円</del>
        @endif
    </span>
    @if ($coupon->discount_rate > 0)
        <span class="savings">
            <strong>{{ $coupon->discount_rate }}%OFF</strong>
            <span>{{ number_format($coupon->regular_total - $coupon->customer_total) }}円お得</span>
        </span>
    @endif
</span>

<div class="summary-row"><span>Tạm tính</span><span>@vnd($quote->subtotal)</span></div>
@if ($quote->discount > 0)
    <div class="summary-row" style="color: var(--success)"><span>Giảm giá ({{ $quote->couponCode }})</span><span>-@vnd($quote->discount)</span></div>
@endif
<div class="summary-row"><span>Phí vận chuyển</span><span>{{ $quote->shippingFee > 0 ? \App\Support\Money::format($quote->shippingFee) : 'Miễn phí' }}</span></div>
@if ($quote->shippingFee > 0)
    <p class="muted small">Miễn phí vận chuyển cho đơn từ @vnd(\App\Services\PricingService::FREE_SHIPPING_THRESHOLD).</p>
@endif
<div class="summary-row summary-total"><span>Tổng cộng</span><span class="price" data-testid="order-total">@vnd($quote->total)</span></div>

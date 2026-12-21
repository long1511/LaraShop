<!doctype html>
<html lang="vi">
<body style="font-family: Arial, sans-serif; color: #1f2937; max-width: 560px; margin: 0 auto;">
    <h2 style="color: #0f766e;">Cảm ơn bạn đã đặt hàng!</h2>
    <p>Xin chào {{ $order->shipping_name }}, đơn hàng <strong>{{ $order->code }}</strong> đã được ghi nhận.</p>
    <table width="100%" cellpadding="6" style="border-collapse: collapse;">
        @foreach ($order->items as $item)
            <tr style="border-bottom: 1px solid #e5e7eb;">
                <td>{{ $item->product_name }} × {{ $item->quantity }}</td>
                <td align="right">@vnd($item->line_total)</td>
            </tr>
        @endforeach
        <tr><td>Tạm tính</td><td align="right">@vnd($order->subtotal)</td></tr>
        @if ($order->discount_total > 0)
            <tr><td>Giảm giá ({{ $order->coupon_code }})</td><td align="right">-@vnd($order->discount_total)</td></tr>
        @endif
        <tr><td>Phí vận chuyển</td><td align="right">@vnd($order->shipping_fee)</td></tr>
        <tr><td><strong>Tổng cộng</strong></td><td align="right"><strong>@vnd($order->total)</strong></td></tr>
    </table>
    <p>Giao đến: {{ $order->shipping_address }} ({{ $order->shipping_phone }})</p>
</body>
</html>

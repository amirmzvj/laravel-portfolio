{{-- Printable invoice; hidden on screen, shown alone when printing. --}}
<div class="print-invoice" aria-hidden="true">
    <div class="invoice-head">
        <strong>نوا شاپ</strong>
        <span>فاکتور فروش</span>
    </div>
    <table class="invoice-meta">
        <tr><th>کد سفارش</th><td>{{ \App\Support\Fa::digits($order->id) }}</td>
            <th>تاریخ ثبت</th><td>{{ \App\Support\Fa::digits($order->created_at->format('Y/m/d')) }}</td></tr>
        <tr><th>نام گیرنده</th><td>{{ $order->customer_name }}</td>
            <th>شماره موبایل</th><td dir="ltr">{{ \App\Support\Fa::digits($order->phone) }}</td></tr>
        <tr><th>نشانی</th><td colspan="3">{{ $order->address }}</td></tr>
        <tr><th>وضعیت سفارش</th><td colspan="3">{{ $order->statusLabel() }}</td></tr>
    </table>
    <table class="invoice-items">
        <thead>
            <tr><th>کالا</th><th>تعداد</th><th>قیمت واحد</th><th>جمع</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ \App\Support\Fa::digits($item->quantity) }}</td>
                    <td>{{ \App\Support\Fa::money($item->price) }}</td>
                    <td>{{ \App\Support\Fa::money($item->price * $item->quantity) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <table class="invoice-totals">
        @if ($order->discount > 0)
            <tr><th>تخفیف کد {{ $order->coupon_code }}</th><td>− {{ \App\Support\Fa::money($order->discount) }}</td></tr>
        @endif
        <tr class="invoice-grand"><th>مبلغ قابل پرداخت</th><td>{{ \App\Support\Fa::money($order->total) }}</td></tr>
    </table>
    <p class="invoice-thanks">از خرید شما از نوا شاپ سپاسگزاریم.</p>
</div>

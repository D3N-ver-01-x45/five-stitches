{{--
    POS-style order slip, 80 mm wide (thermal receipt printers), also fine on A4.
    Self-contained CSS so it prints the same everywhere. Add ?print=1 to open the print dialog.
--}}
@php
    $peso = fn ($amount) => '₱'.number_format((float) $amount, 2);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Receipt {{ $order->order_number }} · {{ config('app.name') }}</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #F8F4EB; color: #111; font: 12px/1.45 "Courier New", ui-monospace, monospace; }
        .slip { width: 80mm; margin: 24px auto; padding: 6mm 5mm 8mm; background: #fff; box-shadow: 0 2px 10px rgba(39, 51, 39, .12); }
        .center { text-align: center; }
        .logo { width: 34mm; height: auto; filter: grayscale(1); }
        .shop { font-size: 16px; font-weight: 700; letter-spacing: .5px; margin: 2mm 0 0; }
        .muted { color: #444; }
        .rule { border: 0; border-top: 1px dashed #000; margin: 3mm 0; }
        .row { display: flex; justify-content: space-between; gap: 3mm; }
        .row span:last-child { text-align: right; white-space: nowrap; }
        .item { margin-bottom: 1.5mm; }
        .item-name { word-break: break-word; }
        .big { font-size: 14px; font-weight: 700; }
        .thanks { font-size: 15px; font-weight: 700; margin: 4mm 0 1mm; }
        .small { font-size: 10px; }
        .actions { display: flex; justify-content: center; gap: 10px; margin: 0 auto 32px; font-family: Inter, system-ui, sans-serif; }
        .btn { border: 1.5px solid #3E5641; border-radius: 999px; padding: 10px 20px; font-size: 14px; font-weight: 600; color: #3E5641; background: #fff; text-decoration: none; cursor: pointer; }
        .btn-primary { background: #3E5641; color: #fff; }
        @media print {
            body { background: #fff; }
            .slip { margin: 0; box-shadow: none; width: 80mm; }
            .actions { display: none; }
        }
    </style>
</head>
<body>
    <main class="slip">
        <div class="center">
            <img class="logo" src="{{ asset('images/five-stitches-logo.png') }}" alt="">
            <p class="shop">FIVE STITCHES</p>
            <div class="muted small">Crafted with Care, Stitched with Love</div>
            <div class="muted small">{{ App\Support\ShopSettings::get('shop_address') }}</div>
            @if (App\Support\ShopSettings::get('shop_contact'))
                <div class="muted small">{{ App\Support\ShopSettings::get('shop_contact') }}</div>
            @endif
        </div>

        <hr class="rule">

        <div class="row"><span>Order no.</span><span><strong>{{ $order->order_number }}</strong></span></div>
        <div class="row"><span>Date</span><span>{{ $order->created_at->timezone('Asia/Manila')->format('M j, Y g:i A') }}</span></div>
        <div class="row"><span>Customer</span><span>{{ Str::limit($order->customer_name, 22) }}</span></div>
        <div class="row"><span>Release</span><span>{{ $order->release_method->label() }}</span></div>
        @if ($order->date_needed)
            <div class="row"><span>Needed by</span><span>{{ $order->date_needed->format('M j, Y') }}</span></div>
        @endif

        <hr class="rule">

        @foreach ($order->items as $item)
            <div class="item">
                <div class="item-name">{{ $item->product_name }}@if ($item->color) ({{ $item->color }})@endif</div>
                <div class="row muted">
                    <span>{{ $item->quantity }} x {{ $peso($item->unit_price) }}</span>
                    <span>{{ $peso($item->lineTotal()) }}</span>
                </div>
            </div>
        @endforeach

        <hr class="rule">

        <div class="row"><span>Items</span><span>{{ $order->totalQuantity() }}</span></div>
        <div class="row big"><span>TOTAL</span><span>{{ $peso($order->total) }}</span></div>
        <div class="row"><span>50% down payment</span><span>{{ $peso($order->downPayment()) }}</span></div>
        <div class="row"><span>Balance on release</span><span>{{ $peso($order->balance()) }}</span></div>

        <hr class="rule">

        <div class="row"><span>Payment</span><span>{{ $order->payment_method->label() }}</span></div>
        <div class="row"><span>Status</span><span>{{ $order->down_payment_paid ? 'DOWN PAYMENT PAID' : ($order->payment_reference ? 'PAYMENT SENT – CHECKING' : 'UNPAID') }}</span></div>
        @if ($order->payment_reference)
            <div class="row"><span>GCash ref.</span><span>{{ $order->payment_reference }}</span></div>
        @endif

        <hr class="rule">

        <div class="center">
            <p class="thanks">THANK YOU FOR ORDERING!</p>
            <div class="muted">Handmade one stitch at a time.</div>
            <div class="muted small" style="margin-top: 3mm">Report any defect within 7 days of release.</div>
            <div class="muted small">Final price & delivery fee are confirmed by message.</div>
            <div class="small" style="margin-top: 3mm">*** ORDER SLIP — NOT AN OFFICIAL RECEIPT ***</div>
        </div>
    </main>

    <div class="actions">
        <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
        <a class="btn" href="{{ auth()->user()?->isStaff() ? route('admin.orders.show', $order) : route('orders.thanks', $order->access_token) }}">Back to order</a>
    </div>

    @if (request()->boolean('print'))
        <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
    @endif
</body>
</html>

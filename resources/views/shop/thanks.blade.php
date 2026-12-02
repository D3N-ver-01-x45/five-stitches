{{-- Figma: Screens › BUYER pages › "B5 · Order confirmed" (node 30:269), plus the GCash payment box. --}}
@php
    use App\Enums\PaymentMethod;
    use App\Enums\ReleaseMethod;
    use App\Support\Money;

    $firstName = Str::of($order->customer_name)->before(' ')->limit(30);
    $isGCash = $order->payment_method === PaymentMethod::GCash;
    $qr = $gcash['qr'] && is_file(public_path($gcash['qr'])) ? asset($gcash['qr']) : null;
@endphp
<x-shop-layout title="Thank you for ordering">
    <div class="mx-auto flex max-w-[640px] flex-col items-center gap-6 px-5 pb-[88px] pt-[72px] text-center">
        <!-- icon/check -->
        <div class="flex h-[76px] w-[76px] items-center justify-center rounded-full bg-sage-light" aria-hidden="true">
            <svg class="h-9 w-9 text-forest" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5" /></svg>
        </div>

        <div>
            <h1 class="font-heading text-[40px] font-bold leading-tight text-ink sm:text-5xl">Thank you, {{ $firstName }}!</h1>
            <p class="mt-4 text-[17px] leading-relaxed text-muted">
                Your order number is <strong class="font-semibold text-ink">{{ $order->order_number }}</strong>.
                We will message you at {{ $order->customer_contact }} to confirm the final price and release date.
            </p>
        </div>

        <x-auth-session-status class="w-full rounded-xl bg-sage-light px-5 py-3 text-left" :status="session('status')" />

        <!-- Order details -->
        <dl class="w-full rounded-[20px] border border-line bg-white px-6 py-5 text-left text-[15px]">
            @foreach ($order->items as $item)
                <div class="flex justify-between gap-4 py-1">
                    <dt class="text-ink">{{ $item->quantity }} × {{ $item->product_name }}</dt>
                    <dd class="text-ink">{{ Money::peso($item->lineTotal()) }}</dd>
                </div>
            @endforeach
            <div class="mt-2 flex justify-between border-t border-line pt-3 font-semibold text-ink">
                <dt>Estimated total</dt><dd>{{ Money::peso($order->total) }}</dd>
            </div>
            <div class="flex justify-between py-1 font-semibold text-forest">
                <dt>Down payment ({{ $order->payment_method->label() }})</dt><dd>{{ Money::peso($order->downPayment()) }}</dd>
            </div>
            <div class="flex justify-between gap-4 py-1">
                <dt class="text-muted">Release</dt>
                <dd class="text-right text-muted">
                    {{ $order->release_method->label() }}@if ($order->date_needed) · needed by {{ $order->date_needed->format('M j') }}@endif
                </dd>
            </div>
            <div class="flex justify-between gap-4 py-1">
                <dt class="text-muted">Payment</dt>
                <dd class="text-right {{ $order->down_payment_paid ? 'font-semibold text-forest' : 'text-muted' }}">{{ $order->paymentState() }}</dd>
            </div>
        </dl>

        @if ($isGCash && ! $order->down_payment_paid)
            <!-- Pay with GCash -->
            <section class="w-full rounded-[20px] border-[1.5px] border-forest bg-white p-6 text-left" aria-labelledby="pay-title">
                <h2 id="pay-title" class="font-heading text-2xl font-bold text-ink">Pay the down payment with GCash</h2>
                <p class="mt-1 text-[15px] text-muted">
                    Send <strong class="text-ink">{{ Money::peso($order->downPayment()) }}</strong> and put
                    <strong class="text-ink">{{ $order->order_number }}</strong> in the message, so we know it’s yours.
                </p>

                <div class="mt-5 flex flex-col gap-5 sm:flex-row sm:items-start">
                    @if ($qr)
                        <img src="{{ $qr }}" alt="GCash QR code for {{ $gcash['name'] ?? 'Five Stitches' }}" width="168" height="168"
                             class="h-[168px] w-[168px] shrink-0 self-center rounded-xl border border-line object-contain p-1.5 sm:self-start">
                    @endif

                    <div class="flex flex-1 flex-col gap-3">
                        @if ($gcash['number'])
                            <dl class="space-y-2 text-[15px]">
                                @if ($gcash['name'])
                                    <div><dt class="text-[13px] text-muted">GCash name</dt><dd class="font-semibold text-ink">{{ $gcash['name'] }}</dd></div>
                                @endif
                                <div x-data="{ copied: false }">
                                    <dt class="text-[13px] text-muted">GCash number</dt>
                                    <dd class="flex items-center gap-3">
                                        <span class="font-semibold tracking-wide text-ink">{{ $gcash['number'] }}</span>
                                        <button type="button" x-show="navigator.clipboard" x-cloak
                                                x-on:click="navigator.clipboard.writeText(@js(preg_replace('/\s+/', '', $gcash['number']))); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="rounded-full border border-line px-3 py-1 text-xs font-semibold text-forest hover:border-forest">
                                            <span x-text="copied ? 'Copied!' : 'Copy'">Copy</span>
                                        </button>
                                    </dd>
                                </div>
                            </dl>
                        @elseif (! $gcash['payment_link'])
                            <p class="text-[15px] text-muted">We will send our GCash details when we message you.</p>
                        @endif

                        @if ($gcash['payment_link'])
                            <a href="{{ $gcash['payment_link'] }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center justify-center gap-2 self-start rounded-full bg-[#007DFE] px-6 py-3.5 text-[15px] font-semibold leading-none text-white hover:bg-[#0067D4] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#007DFE] focus-visible:ring-offset-2">
                                Pay with GCash
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8" /></svg>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- Reference number -->
                <form method="POST" action="{{ route('orders.payment', $order->access_token) }}" class="mt-6 border-t border-line pt-5">
                    @csrf
                    <x-input-label for="payment_reference" value="After paying, enter the GCash reference number" />
                    <div class="mt-2 flex flex-col gap-3 sm:flex-row">
                        <x-text-input id="payment_reference" name="payment_reference" class="block w-full sm:flex-1" maxlength="40"
                                      inputmode="numeric" autocomplete="off" placeholder="e.g. 1234 567 890123"
                                      :value="old('payment_reference', $order->payment_reference)" aria-describedby="payment_reference-error" />
                        <button type="submit" class="rounded-full bg-forest px-6 py-3.5 text-[15px] font-semibold leading-none text-white hover:bg-forest-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2">
                            {{ $order->payment_reference ? 'Update' : 'Send' }}
                        </button>
                    </div>
                    <x-input-error id="payment_reference-error" :messages="$errors->get('payment_reference')" class="mt-2" />
                    <p class="mt-2 text-[13px] text-muted">You can find it in GCash › Inbox or Transactions. We check every payment before we start crocheting.</p>
                </form>
            </section>
        @endif

        <!-- What happens next -->
        <div class="w-full text-left text-[15px] leading-relaxed">
            <p class="font-semibold text-ink">What happens next</p>
            <ol class="mt-1 text-muted">
                <li>1. We check if your design can be made and confirm the price.</li>
                <li>2. You send the 50% down payment, then we start crocheting.</li>
                <li>3. Pay the balance when your order is released.</li>
            </ol>
            <p class="mt-3 text-[13px] text-muted">Save or bookmark this page — it’s the link to your order.</p>
        </div>

        <div class="flex flex-wrap justify-center gap-3">
            <a href="{{ route('orders.receipt', $order->access_token) }}?print=1" target="_blank"
               class="inline-flex items-center gap-2 rounded-full bg-forest px-6 py-3.5 text-[15px] font-semibold leading-none text-white hover:bg-forest-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M6 14h12v7H6z" /></svg>
                Print receipt
            </a>
            <a href="{{ route('home') }}"
               class="rounded-full border-[1.5px] border-forest px-6 py-3.5 text-[15px] font-semibold leading-none text-forest hover:bg-forest hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2">
                Back to shop
            </a>
        </div>
    </div>
</x-shop-layout>

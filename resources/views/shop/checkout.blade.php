{{-- Figma: Screens › BUYER pages › "B4 · Order form" (node 30:160) --}}
@php
    use App\Enums\PaymentMethod;
    use App\Enums\ReleaseMethod;
    use App\Support\Money;

    $release = old('release_method', ReleaseMethod::Pickup->value);
    $payment = old('payment_method', PaymentMethod::GCash->value);
@endphp
<x-shop-layout title="Order form">
    <div class="mx-auto flex max-w-[1440px] flex-col gap-6 px-5 pb-[88px] pt-9 sm:px-10 xl:px-[120px]">
        <a href="{{ route('cart.index') }}" class="self-start py-2.5 text-[15px] font-semibold text-forest hover:underline hover:underline-offset-4">← Back to cart</a>
        <h1 class="font-heading text-[40px] font-bold leading-none text-ink sm:text-5xl">Order form</h1>

        @if ($errors->any())
            <div class="rounded-xl border border-[#E8B4AD] bg-[#FBEDEB] px-5 py-4 text-sm text-[#8A3B33]" role="alert">
                Please check the fields marked below.
            </div>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" novalidate
              x-data="{ release: @js($release), sending: false }" @submit="sending = true"
              class="flex flex-col gap-10 lg:flex-row lg:items-start">
            @csrf

            <div class="flex flex-1 flex-col gap-8 lg:max-w-[780px]">
                <!-- Your details -->
                <section class="flex flex-col gap-3">
                    <h2 class="font-heading text-2xl font-bold text-ink">Your details</h2>

                    <div>
                        <x-input-label for="customer_name" value="Full name" />
                        <x-text-input id="customer_name" name="customer_name" class="mt-2 block w-full" maxlength="80"
                                      :value="old('customer_name', $user?->name)" placeholder="Juan Dela Cruz"
                                      required autocomplete="name" aria-describedby="customer_name-error" />
                        <x-input-error id="customer_name-error" :messages="$errors->get('customer_name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="customer_contact" value="Facebook name or mobile number" />
                        <x-text-input id="customer_contact" name="customer_contact" class="mt-2 block w-full" maxlength="80"
                                      :value="old('customer_contact')" placeholder="09XX XXX XXXX"
                                      required autocomplete="tel" aria-describedby="customer_contact-error" />
                        <x-input-error id="customer_contact-error" :messages="$errors->get('customer_contact')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="date_needed" value="Date needed (optional)" />
                        <x-text-input id="date_needed" name="date_needed" type="date" class="mt-2 block w-full"
                                      :value="old('date_needed')" min="{{ today()->toDateString() }}"
                                      aria-describedby="date_needed-error" />
                        <x-input-error id="date_needed-error" :messages="$errors->get('date_needed')" class="mt-2" />
                    </div>
                </section>

                <!-- Release method -->
                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-3 font-heading text-2xl font-bold text-ink">Release method</legend>
                    @foreach (ReleaseMethod::cases() as $method)
                        <x-option-card name="release_method" :value="$method->value" :checked="$release === $method->value"
                                       :title="$method->label()" :description="$method->description()"
                                       x-on:change="release = $event.target.value" />
                    @endforeach
                    <x-input-error :messages="$errors->get('release_method')" />

                    <div x-show="release === @js(ReleaseMethod::Delivery->value)" @style(['display: none' => $release !== ReleaseMethod::Delivery->value]) class="mt-1">
                        <x-input-label for="delivery_address" value="Delivery address" />
                        <x-text-input id="delivery_address" name="delivery_address" class="mt-2 block w-full" maxlength="255"
                                      :value="old('delivery_address')" placeholder="House no., street, barangay, Legazpi City"
                                      autocomplete="street-address" aria-describedby="delivery_address-error" />
                        <x-input-error id="delivery_address-error" :messages="$errors->get('delivery_address')" class="mt-2" />
                    </div>
                </fieldset>

                <!-- Design details -->
                <section class="flex flex-col gap-3">
                    <h2 class="font-heading text-2xl font-bold text-ink">Design details</h2>
                    <div>
                        <x-input-label for="notes" value="Color, size and add-ons (optional)" />
                        <textarea id="notes" name="notes" rows="3" maxlength="1000"
                                  placeholder="e.g. tote in cream and sage, with lining; keychain with initial K"
                                  class="mt-2 block w-full rounded-lg border-line bg-white px-4 py-3 text-ink placeholder:text-muted/60 focus:border-forest focus:ring-forest"
                                  aria-describedby="notes-error">{{ old('notes') }}</textarea>
                        <x-input-error id="notes-error" :messages="$errors->get('notes')" class="mt-2" />
                    </div>
                </section>

                <!-- Payment -->
                <fieldset class="flex flex-col gap-3">
                    <legend class="mb-3 font-heading text-2xl font-bold text-ink">Payment</legend>
                    @foreach (PaymentMethod::cases() as $method)
                        <x-option-card name="payment_method" :value="$method->value" :checked="$payment === $method->value"
                                       :title="$method->label()" :description="$method->description()" />
                    @endforeach
                    <x-input-error :messages="$errors->get('payment_method')" />
                </fieldset>
            </div>

            <!-- Your order -->
            <aside class="flex w-full shrink-0 flex-col gap-3 rounded-[20px] border border-line bg-white p-6 lg:sticky lg:top-6 lg:w-[380px]">
                <h2 class="text-xl font-semibold text-ink">Your order</h2>
                <ul class="flex flex-col gap-3 text-[15px]">
                    @foreach ($lines as $line)
                        <li class="flex justify-between gap-4">
                            <span class="text-ink">{{ $line->quantity }} × {{ $line->product->name }}</span>
                            <span class="text-ink">{{ Money::peso($line->total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <div class="flex justify-between border-t border-line pt-3 text-[19px] font-semibold text-ink">
                    <span>Estimated total</span><span>{{ Money::peso($total) }}</span>
                </div>
                <div class="flex justify-between text-[15px] font-semibold text-forest">
                    <span>50% down payment</span><span>{{ Money::peso($downPayment) }}</span>
                </div>
                <p class="text-[13px] leading-normal text-muted">
                    Final price, release date and any delivery fee are confirmed by message before production starts.
                </p>
                <button type="submit" x-bind:disabled="sending"
                        class="w-full rounded-full bg-forest px-7 py-4 text-[17px] font-semibold leading-none text-white transition hover:bg-forest-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-70">
                    <span x-show="!sending">Place order</span>
                    <span x-show="sending" x-cloak>Placing order…</span>
                </button>
            </aside>
        </form>
    </div>
</x-shop-layout>

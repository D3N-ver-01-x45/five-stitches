{{-- Shop settings — admin (owner) only. Used by the checkout, thank-you page, receipt and footer. --}}
@php
    $field = 'mt-2 block h-12 w-full rounded-lg border-line bg-white px-4 text-ink placeholder:text-muted/60 focus:border-forest focus:ring-forest';
@endphp
<x-app-layout>
    <x-slot:title>Shop settings</x-slot:title>

    <h1 class="font-heading text-[40px] font-bold leading-none text-ink">Shop settings</h1>
    <p class="mt-2 text-sm text-muted">Only admins can see this page. Changes show on the shop right away.</p>

    <x-auth-session-status class="mt-5 rounded-xl bg-sage-light px-4 py-3" :status="session('status')" />
    <x-upload-too-big class="mt-5" />
    @if ($errors->any())
        <div class="mt-5 rounded-xl border border-[#E8B4AD] bg-[#FBEDEB] px-4 py-3 text-sm text-[#8A3B33]" role="alert">
            Please check the fields marked below.
        </div>
    @endif

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" novalidate
          x-data="{ preview: null, removing: false, shrinking: false }"
          @submit="if (shrinking) $event.preventDefault()"
          class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        @csrf @method('PUT')

        <div class="space-y-6">
            <!-- Shop info -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-xl font-bold text-ink">Shop info</h2>
                <p class="mt-1 text-sm text-muted">On the receipt, the shop footer and the “Pick up” option.</p>
                <div class="mt-4 grid gap-4">
                    <div>
                        <x-input-label for="shop_address" value="Pickup address" />
                        <input id="shop_address" name="shop_address" maxlength="150" value="{{ old('shop_address', $values['shop_address']) }}"
                               placeholder="Barangay 42 – Rawis, Legazpi City, Albay" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('shop_address')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="shop_contact" value="Contact (Facebook page or number)" />
                        <input id="shop_contact" name="shop_contact" maxlength="100" value="{{ old('shop_contact', $values['shop_contact']) }}"
                               placeholder="facebook.com/fivestitches" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('shop_contact')" class="mt-2" />
                    </div>
                </div>
            </section>

            <!-- GCash -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-xl font-bold text-ink">GCash payment</h2>
                <p class="mt-1 text-sm text-muted">Shown to buyers who choose GCash, right after they order.</p>
                <div class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="gcash_name" value="GCash account name" />
                        <input id="gcash_name" name="gcash_name" maxlength="80" value="{{ old('gcash_name', $values['gcash_name']) }}"
                               placeholder="e.g. Kyle D." class="{{ $field }}">
                        <x-input-error :messages="$errors->get('gcash_name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="gcash_number" value="GCash number" />
                        <input id="gcash_number" name="gcash_number" maxlength="20" inputmode="tel" value="{{ old('gcash_number', $values['gcash_number']) }}"
                               placeholder="0917 123 4567" class="{{ $field }}">
                        <x-input-error :messages="$errors->get('gcash_number')" class="mt-2" />
                    </div>
                </div>
                <div class="mt-4">
                    <x-input-label for="gcash_payment_link" value="Payment link (optional)" />
                    <input id="gcash_payment_link" name="gcash_payment_link" type="url" maxlength="255"
                           value="{{ old('gcash_payment_link', $values['gcash_payment_link']) }}"
                           placeholder="https://… (PayMongo or Xendit link)" class="{{ $field }}">
                    <p class="mt-1.5 text-xs text-muted">If set, buyers see a blue “Pay with GCash” button. Leave empty if you only use your QR and number.</p>
                    <x-input-error :messages="$errors->get('gcash_payment_link')" class="mt-2" />
                </div>
            </section>

            <!-- Homepage -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-xl font-bold text-ink">Homepage</h2>
                <label class="mt-4 flex cursor-pointer items-start gap-3">
                    <input type="hidden" name="show_home_video" value="0">
                    <input type="checkbox" name="show_home_video" value="1" @checked(old('show_home_video', $values['show_home_video']) !== '0')
                           @disabled(! $videoUrl)
                           class="mt-0.5 h-[18px] w-[18px] rounded border-line text-forest focus:ring-forest disabled:opacity-40">
                    <span>
                        <span class="block text-sm font-semibold text-ink">Show the video ad on the homepage</span>
                        <span class="block text-[13px] text-muted">
                            @if ($videoUrl)
                                Plays muted under the welcome section. <a href="{{ $videoUrl }}" target="_blank" class="font-semibold text-forest underline-offset-4 hover:underline">Watch it</a>
                            @else
                                No video found at public/{{ App\Support\ShopSettings::HOME_VIDEO }}.
                            @endif
                        </span>
                    </span>
                </label>
            </section>
        </div>

        <div class="space-y-6">
            <!-- QR -->
            <section class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-heading text-xl font-bold text-ink">GCash QR code</h2>
                <p class="mt-1 text-[13px] text-muted">In GCash: Profile › My QR code › Download.</p>
                <div class="mx-auto mt-4 flex aspect-square w-full max-w-[240px] items-center justify-center overflow-hidden rounded-xl border border-line bg-cream">
                    <template x-if="preview"><img x-bind:src="preview" alt="New QR preview" class="h-full w-full object-contain p-2"></template>
                    @if ($qrUrl)
                        <img x-show="!preview && !removing" src="{{ $qrUrl }}" alt="Current GCash QR code" class="h-full w-full object-contain p-2">
                    @endif
                    <p x-show="!preview && {{ $qrUrl ? 'removing' : 'true' }}" class="px-6 text-center text-sm text-muted">No QR code yet</p>
                </div>
                <label for="gcash_qr" class="mt-4 flex cursor-pointer items-center justify-center gap-2 rounded-full border-[1.5px] border-dashed border-sage px-4 py-3 text-sm font-semibold text-forest transition hover:border-forest hover:bg-sage-light/50 focus-within:ring-2 focus-within:ring-forest">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                    {{ $qrUrl ? 'Upload a new QR' : 'Upload QR code' }}
                    <input id="gcash_qr" name="gcash_qr" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           x-on:change="shrinking = true; preview = await $shrinkInto($event.target, { maxSide: 1200, keepPng: true }); shrinking = false; removing = false">
                </label>
                <x-input-error :messages="$errors->get('gcash_qr')" class="mt-2" />
                @if ($hasUploadedQr)
                    <label class="mt-3 flex items-center gap-2 text-sm text-muted" x-show="!preview">
                        <input type="checkbox" name="remove_gcash_qr" value="1" x-model="removing"
                               class="h-4 w-4 rounded border-line text-forest focus:ring-forest">
                        Remove QR code
                    </label>
                @endif
            </section>

            <section class="rounded-2xl border border-line bg-white p-5">
                <x-primary-button class="w-full" x-bind:disabled="shrinking">Save settings</x-primary-button>
                <p class="mt-3 text-center text-xs text-muted">Empty fields use the values from the server’s .env file.</p>
            </section>
        </div>
    </form>
</x-app-layout>

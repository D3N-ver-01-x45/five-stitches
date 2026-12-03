{{-- Add / edit product. Brand tokens + Form Field / Option styles from Figma. --}}
@php
    use App\Enums\ProductCategory;

    $editing = $product->exists;
    $trackStock = (bool) old('track_stock', $product->track_stock);
    $field = 'mt-2 block w-full rounded-lg border-line bg-white px-4 text-ink placeholder:text-muted/60 focus:border-forest focus:ring-forest';
@endphp
<x-app-layout>
    <x-slot:title>{{ $editing ? 'Edit '.$product->name : 'Add product' }}</x-slot:title>

    <a href="{{ route('admin.products.index') }}" class="inline-block py-2 text-sm text-muted underline-offset-4 hover:text-ink hover:underline">← Back to products</a>
    <h1 class="mt-2 font-heading text-[40px] font-bold leading-none text-ink">{{ $editing ? $product->name : 'Add product' }}</h1>
    @if ($editing)
        <p class="mt-2 text-sm text-muted">
            Shop link: <a href="{{ route('products.show', $product) }}" target="_blank" class="text-forest underline-offset-4 hover:underline">/products/{{ $product->slug }}</a>
        </p>
    @endif

    <x-upload-too-big class="mt-6" />

    @if ($errors->any())
        <div class="mt-6 rounded-xl border border-[#E8B4AD] bg-[#FBEDEB] px-4 py-3 text-sm text-[#8A3B33]" role="alert">
            Please check the fields marked below.
        </div>
    @endif

    <form method="POST" enctype="multipart/form-data" novalidate
          action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}"
          x-data="{ track: @js($trackStock), preview: null, removing: false, saving: false, shrinking: false }"
          @submit="if (shrinking) { $event.preventDefault(); return; } saving = true"
          class="mt-6 grid gap-6 xl:grid-cols-[1fr_360px]">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6">
            <!-- Details -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-xl font-bold text-ink">Details</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-[1fr_220px]">
                    <div>
                        <x-input-label for="name" value="Product name" />
                        <input id="name" name="name" type="text" maxlength="80" required value="{{ old('name', $product->name) }}"
                               placeholder="e.g. Sunflower Bouquet" class="{{ $field }} h-12">
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="category" value="Category" />
                        <select id="category" name="category" required class="{{ $field }} h-12">
                            <option value="" disabled @selected(! old('category', $product->category?->value))>Choose…</option>
                            @foreach (ProductCategory::cases() as $category)
                                <option value="{{ $category->value }}" @selected(old('category', $product->category?->value) === $category->value)>{{ $category->label() }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category')" class="mt-2" />
                    </div>
                </div>
                <div class="mt-4">
                    <x-input-label for="description" value="Description" />
                    <textarea id="description" name="description" rows="3" maxlength="2000" required
                              placeholder="What it is, the yarn, and other styles you can make"
                              class="{{ $field }} py-3">{{ old('description', $product->description) }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>
                <div class="mt-4">
                    <x-input-label for="options" value="“You can choose” (optional)" />
                    <input id="options" name="options" type="text" maxlength="500" value="{{ old('options', $product->options) }}"
                           placeholder="e.g. Color, size, beads or charms" class="{{ $field }} h-12">
                    <x-input-error :messages="$errors->get('options')" class="mt-2" />
                </div>
            </section>

            <!-- Price & ready time -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-xl font-bold text-ink">Price &amp; ready time</h2>
                <div class="mt-4 grid gap-4 sm:grid-cols-3">
                    <div>
                        <x-input-label for="base_price" value="Price (₱)" />
                        <div class="relative mt-2">
                            <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-muted">₱</span>
                            <input id="base_price" name="base_price" type="number" min="1" max="100000" step="0.01" required
                                   value="{{ old('base_price', $product->base_price !== null ? (float) $product->base_price : '') }}"
                                   placeholder="250" class="{{ str_replace('mt-2 ', '', $field) }} h-12 pl-8">
                        </div>
                        <p class="mt-1.5 text-xs text-muted">Shown as “from ₱…”.</p>
                        <x-input-error :messages="$errors->get('base_price')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="ready_min_days" value="Ready in, fastest (days)" />
                        <input id="ready_min_days" name="ready_min_days" type="number" min="1" max="60" required
                               value="{{ old('ready_min_days', $product->ready_min_days) }}" class="{{ $field }} h-12">
                        <x-input-error :messages="$errors->get('ready_min_days')" class="mt-2" />
                    </div>
                    <div>
                        <x-input-label for="ready_max_days" value="Ready in, slowest (days)" />
                        <input id="ready_max_days" name="ready_max_days" type="number" min="1" max="90" required
                               value="{{ old('ready_max_days', $product->ready_max_days) }}" class="{{ $field }} h-12">
                        <x-input-error :messages="$errors->get('ready_max_days')" class="mt-2" />
                    </div>
                </div>
            </section>

            <!-- Inventory -->
            <section class="rounded-2xl border border-line bg-white p-5 sm:p-6">
                <h2 class="font-heading text-xl font-bold text-ink">Inventory</h2>
                <fieldset class="mt-4 grid gap-3 sm:grid-cols-2">
                    <legend class="sr-only">How this product is sold</legend>
                    <x-option-card name="track_stock" value="0" :checked="! $trackStock" x-on:change="track = false"
                                   title="Made to order" description="Always orderable — you crochet it after the order" />
                    <x-option-card name="track_stock" value="1" :checked="$trackStock" x-on:change="track = true"
                                   title="Track stock" description="Ready-made pieces — sells out when stock hits 0" />
                </fieldset>
                <div x-show="track" @style(['display: none' => ! $trackStock]) class="mt-4 max-w-[220px]">
                    <x-input-label for="stock" value="Pieces in stock" />
                    <input id="stock" name="stock" type="number" min="0" max="9999" step="1"
                           value="{{ old('stock', $product->stock) }}" class="{{ $field }} h-12">
                    <p class="mt-1.5 text-xs text-muted">Goes down by itself when someone orders.</p>
                    <x-input-error :messages="$errors->get('stock')" class="mt-2" />
                </div>
            </section>
        </div>

        <!-- Right column -->
        <div class="space-y-6">
            <!-- Photo -->
            <section class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-heading text-xl font-bold text-ink">Photo</h2>
                <div class="mt-4 aspect-square overflow-hidden rounded-xl border border-line bg-cream">
                    <img x-bind:src="preview ?? (removing ? @js(asset('images/five-stitches-logo.png')) : @js($product->imageUrl()))"
                         src="{{ $product->imageUrl() }}" alt="Product photo preview" class="h-full w-full object-cover">
                </div>
                <label for="image" class="mt-4 flex cursor-pointer items-center justify-center gap-2 rounded-full border-[1.5px] border-dashed border-sage px-4 py-3 text-sm font-semibold text-forest transition hover:border-forest hover:bg-sage-light/50 focus-within:ring-2 focus-within:ring-forest">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3" /></svg>
                    <span x-text="preview ? 'Choose a different photo' : @js($product->image ? 'Upload a new photo' : 'Upload a photo')">Upload a photo</span>
                    <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="sr-only"
                           x-on:change="shrinking = true; preview = await $shrinkInto($event.target); shrinking = false; removing = false">
                </label>
                <p class="mt-2 text-xs text-muted" x-show="!shrinking">Square photos look best. JPG, PNG or WebP, at least 300 × 300. Big phone photos are made smaller automatically.</p>
                <p class="mt-2 text-xs font-semibold text-forest" x-show="shrinking" x-cloak role="status">Preparing photo…</p>
                <x-input-error :messages="$errors->get('image')" class="mt-2" />

                @if ($editing && $product->image)
                    <label class="mt-3 flex items-center gap-2 text-sm text-muted" x-show="!preview">
                        <input type="checkbox" name="remove_image" value="1" x-model="removing"
                               class="h-4 w-4 rounded border-line text-forest focus:ring-forest">
                        Remove photo (shows the logo instead)
                    </label>
                @endif
            </section>

            <!-- Visibility + save -->
            <section class="rounded-2xl border border-line bg-white p-5">
                <h2 class="font-heading text-xl font-bold text-ink">In the shop</h2>
                <label class="mt-4 flex cursor-pointer items-start gap-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))
                           class="mt-0.5 h-[18px] w-[18px] rounded border-line text-forest focus:ring-forest">
                    <span>
                        <span class="block text-sm font-semibold text-ink">On sale</span>
                        <span class="block text-[13px] text-muted">Untick to hide it from customers without deleting it.</span>
                    </span>
                </label>

                <x-primary-button class="mt-5 w-full" x-bind:disabled="saving || shrinking">
                    <span x-show="!saving">{{ $editing ? 'Save changes' : 'Add product' }}</span>
                    <span x-show="saving" x-cloak>Saving…</span>
                </x-primary-button>
                <a href="{{ route('admin.products.index') }}" class="mt-3 block text-center text-sm font-semibold text-muted hover:text-ink">Cancel</a>
            </section>
        </div>
    </form>

    @if ($editing)
        <!-- Archive (outside the main form) -->
        <section class="mt-6 rounded-2xl border border-[#E8B4AD] bg-white p-5 xl:max-w-[calc(100%-384px)]"
                 x-data="{ sure: false }">
            <h2 class="font-semibold text-ink">Archive this product</h2>
            <p class="mt-1 text-sm text-muted">It disappears from the shop and this list. Old orders are not affected, and you can restore it from “Archived”.</p>
            <form method="POST" action="{{ route('admin.products.destroy', $product) }}" class="mt-3 flex flex-wrap items-center gap-3">
                @csrf @method('DELETE')
                <button type="button" x-show="!sure" x-on:click="sure = true"
                        class="rounded-full border border-[#C9776D] px-4 py-2 text-sm font-semibold text-[#8A3B33] hover:bg-[#FBEDEB]">Archive…</button>
                <template x-if="sure">
                    <span class="flex flex-wrap items-center gap-3">
                        <button type="submit" class="rounded-full bg-[#8A3B33] px-4 py-2 text-sm font-semibold text-white hover:bg-[#71302A]">Yes, archive {{ $product->name }}</button>
                        <button type="button" x-on:click="sure = false" class="text-sm font-semibold text-muted hover:text-ink">Cancel</button>
                    </span>
                </template>
            </form>
        </section>
    @endif
</x-app-layout>

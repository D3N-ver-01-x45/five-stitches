{{-- Product & price (inventory). Built from the S4 · Seller orders styles. --}}
@php
    use App\Enums\ProductCategory;
    use App\Http\Controllers\Admin\ProductController;
    use App\Support\Money;

    $isArchived = $view === 'archived';
    $statCards = [
        'all' => ['Products', $stats['all']],
        'active' => ['On sale', $stats['active']],
        'hidden' => ['Hidden', $stats['hidden']],
        'low' => ['Low / sold out', $stats['low']],
    ];
@endphp
<x-app-layout>
    <x-slot:title>Product & price</x-slot:title>

    <!-- Title row -->
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="font-heading text-[40px] font-bold leading-none text-ink">Product &amp; price</h1>
        <a href="{{ route('admin.products.create') }}"
           class="inline-flex items-center gap-2 rounded-full bg-forest px-5 py-3 text-[15px] font-semibold leading-none text-white transition hover:bg-forest-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14" /></svg>
            Add product
        </a>
    </div>

    <!-- Stats -->
    <div class="mt-6 grid grid-cols-2 gap-2 sm:gap-4 xl:grid-cols-4">
        @foreach ($statCards as $key => [$label, $count])
            <a href="{{ route('admin.products.index', $key === 'all' ? [] : ['view' => $key]) }}"
               class="flex flex-col gap-1 rounded-2xl border bg-white px-4 py-3 transition hover:border-sage focus:outline-none focus-visible:ring-2 focus-visible:ring-forest sm:px-5 sm:py-[18px]
                      {{ $key === 'low' && $count > 0 ? 'border-[#E8C98F]' : 'border-line' }}">
                <span class="text-xs leading-tight text-muted sm:text-sm">{{ $label }}</span>
                <span class="font-heading text-[28px] font-bold leading-tight sm:text-[36px] {{ $key === 'low' && $count > 0 ? 'text-[#5E3F0C]' : 'text-ink' }}">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <!-- Filters + search -->
    <div class="mt-6 flex flex-col gap-3 xl:flex-row xl:items-center xl:justify-between">
        <nav class="flex flex-wrap gap-2" aria-label="Filter products">
            @foreach (ProductController::VIEWS as $key => $label)
                @php $isActive = $view === $key; @endphp
                <a href="{{ route('admin.products.index', array_filter(['view' => $key === 'all' ? null : $key, 'category' => $category?->value, 'q' => $search ?: null])) }}"
                   @if ($isActive) aria-current="true" @endif
                   class="rounded-full px-4 py-2.5 text-sm font-semibold leading-none transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest
                          {{ $isActive ? 'bg-ink text-white' : 'border border-line bg-white text-ink hover:border-sage' }}">
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <form method="GET" action="{{ route('admin.products.index') }}" class="flex flex-col gap-2 sm:flex-row" role="search">
            @if ($view !== 'all') <input type="hidden" name="view" value="{{ $view }}"> @endif
            <label for="category" class="sr-only">Category</label>
            <select id="category" name="category" onchange="this.form.submit()"
                    class="h-11 rounded-full border-line bg-white pl-4 pr-9 text-sm text-ink focus:border-forest focus:ring-forest">
                <option value="">All categories</option>
                @foreach (ProductCategory::cases() as $option)
                    <option value="{{ $option->value }}" @selected($category === $option)>{{ $option->label() }}</option>
                @endforeach
            </select>
            <label for="q" class="sr-only">Search products</label>
            <input id="q" type="search" name="q" value="{{ $search }}" maxlength="80" placeholder="Search products…"
                   class="h-11 rounded-full border-line bg-white px-4 text-sm text-ink placeholder:text-muted/60 focus:border-forest focus:ring-forest sm:w-56">
        </form>
    </div>

    <x-auth-session-status class="mt-5 rounded-xl bg-sage-light px-4 py-3" :status="session('status')" />

    @if ($errors->quick->any())
        <div class="mt-5 rounded-xl border border-[#E8B4AD] bg-[#FBEDEB] px-4 py-3 text-sm text-[#8A3B33]" role="alert">
            Not saved: {{ $errors->quick->first() }}
        </div>
    @endif

    <!-- Products -->
    <div class="mt-5 overflow-hidden rounded-2xl border border-line bg-white">
        @if ($products->isEmpty())
            <div class="px-6 py-16 text-center">
                <p class="font-heading text-2xl font-bold text-ink">{{ $isArchived ? 'Nothing archived' : 'No products here' }}</p>
                <p class="mt-2 text-sm text-muted">
                    {{ $search || $category ? 'Try another search or category.' : ($isArchived ? 'Archived products show up here.' : 'Add your first product to start selling.') }}
                </p>
            </div>
        @else
            <!-- Phones: cards -->
            <ul class="divide-y divide-line lg:hidden">
                @foreach ($products as $product)
                    <li class="flex gap-4 px-4 py-4">
                        <img src="{{ $product->imageUrl() }}" alt="" width="64" height="64" class="h-16 w-16 shrink-0 rounded-xl object-cover">
                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="truncate font-semibold text-ink">{{ $product->name }}</p>
                                    <p class="text-xs text-muted">{{ $product->category->label() }} · ready in {{ $product->readyIn() }}</p>
                                </div>
                                <p class="font-semibold text-ink">{{ Money::peso($product->base_price) }}</p>
                            </div>
                            <div class="mt-2 flex flex-wrap items-center gap-2">
                                <x-stock-badge :product="$product" />
                                @unless ($product->is_active || $isArchived)
                                    <span class="rounded-full bg-[#EEEBE4] px-2.5 py-1 text-[13px] font-semibold leading-none text-muted">Hidden</span>
                                @endunless
                            </div>
                            <div class="mt-3 flex gap-4 text-sm font-semibold">
                                @if ($isArchived)
                                    <form method="POST" action="{{ route('admin.products.restore', $product) }}">@csrf @method('PATCH')
                                        <button type="submit" class="text-forest hover:underline">Restore</button>
                                    </form>
                                @else
                                    <a href="{{ route('admin.products.edit', $product) }}" class="text-forest hover:underline">Edit</a>
                                    <form method="POST" action="{{ route('admin.products.visibility', $product) }}">@csrf @method('PATCH')
                                        <button type="submit" class="text-muted hover:text-ink hover:underline">{{ $product->is_active ? 'Hide' : 'Put on sale' }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <!-- Desktop: table with price + stock editable in place -->
            <div class="hidden overflow-x-auto lg:block">
                <table class="w-full min-w-[920px] text-left">
                    <thead class="border-b border-line bg-[#F7F4EE]">
                        <tr class="text-[13px] font-semibold text-muted">
                            <th scope="col" class="py-3 pl-4">Product</th>
                            <th scope="col" class="w-[130px] py-3 pl-4">Price (₱)</th>
                            <th scope="col" class="w-[200px] py-3 pl-4">Stock</th>
                            <th scope="col" class="w-[110px] py-3 pl-4">Shop</th>
                            <th scope="col" class="w-[230px] py-3 pl-4 pr-4 text-right"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody class="text-[15px] text-ink">
                        @foreach ($products as $product)
                            @php $formId = 'quick-'.$product->id; @endphp
                            <tr class="border-b border-line align-middle last:border-b-0 hover:bg-cream/40">
                                <td class="py-3 pl-4">
                                    <div class="flex items-center gap-3">
                                        <img src="{{ $product->imageUrl() }}" alt="" width="52" height="52" class="h-[52px] w-[52px] shrink-0 rounded-xl object-cover">
                                        <div class="min-w-0">
                                            <p class="truncate font-semibold">{{ $product->name }}</p>
                                            <p class="text-[13px] text-muted">{{ $product->category->label() }} · ready in {{ $product->readyIn() }}</p>
                                        </div>
                                    </div>
                                </td>

                                @if ($isArchived)
                                    <td class="py-3 pl-4">{{ Money::peso($product->base_price) }}</td>
                                    <td class="py-3 pl-4"><x-stock-badge :product="$product" /></td>
                                    <td class="py-3 pl-4 text-muted">Archived</td>
                                    <td class="py-3 pl-4 pr-4 text-right">
                                        <form method="POST" action="{{ route('admin.products.restore', $product) }}">@csrf @method('PATCH')
                                            <button type="submit" class="rounded-full border border-line px-4 py-2 text-sm font-semibold text-forest hover:border-forest">Restore</button>
                                        </form>
                                    </td>
                                @else
                                    <td class="py-3 pl-4">
                                        <label for="price-{{ $product->id }}" class="sr-only">Price of {{ $product->name }}</label>
                                        <input id="price-{{ $product->id }}" form="{{ $formId }}" name="base_price" type="number" min="1" max="100000" step="0.01"
                                               value="{{ (float) $product->base_price }}" required
                                               class="h-10 w-[110px] rounded-lg border-line bg-white px-3 text-[15px] text-ink focus:border-forest focus:ring-forest">
                                    </td>
                                    <td class="py-3 pl-4">
                                        @if ($product->track_stock)
                                            <div class="flex items-center gap-2">
                                                <label for="stock-{{ $product->id }}" class="sr-only">Stock of {{ $product->name }}</label>
                                                <input id="stock-{{ $product->id }}" form="{{ $formId }}" name="stock" type="number" min="0" max="9999" step="1"
                                                       value="{{ $product->stock }}"
                                                       class="h-10 w-[76px] rounded-lg border-line bg-white px-3 text-[15px] text-ink focus:border-forest focus:ring-forest">
                                                <x-stock-badge :product="$product" />
                                            </div>
                                        @else
                                            <x-stock-badge :product="$product" />
                                        @endif
                                    </td>
                                    <td class="py-3 pl-4">
                                        <form method="POST" action="{{ route('admin.products.visibility', $product) }}">@csrf @method('PATCH')
                                            <button type="submit" title="{{ $product->is_active ? 'Click to hide from the shop' : 'Click to put on sale' }}"
                                                    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[13px] font-semibold leading-none transition focus:outline-none focus-visible:ring-2 focus-visible:ring-forest
                                                           {{ $product->is_active ? 'bg-sage-light text-[#2C4537] hover:bg-sage' : 'bg-[#EEEBE4] text-muted hover:bg-line' }}">
                                                <span class="h-1.5 w-1.5 rounded-full {{ $product->is_active ? 'bg-forest' : 'bg-muted/50' }}" aria-hidden="true"></span>
                                                {{ $product->is_active ? 'On sale' : 'Hidden' }}
                                            </button>
                                        </form>
                                    </td>
                                    <td class="py-3 pl-4 pr-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <form id="{{ $formId }}" method="POST" action="{{ route('admin.products.quick', $product) }}">@csrf @method('PATCH')
                                                <button type="submit" class="rounded-full bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-dark focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2">
                                                    Save<span class="sr-only"> price and stock of {{ $product->name }}</span>
                                                </button>
                                            </form>
                                            <a href="{{ route('admin.products.edit', $product) }}"
                                               class="rounded-full border border-line px-4 py-2 text-sm font-semibold text-forest hover:border-forest focus:outline-none focus-visible:ring-2 focus-visible:ring-forest">
                                                Edit<span class="sr-only"> {{ $product->name }}</span>
                                            </a>
                                        </div>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if ($products->hasPages())
        <div class="mt-6">{{ $products->links() }}</div>
    @endif

    <p class="mt-4 text-[13px] text-muted">
        Changing a price only affects new orders. Orders already placed keep the price they were made at.
    </p>
</x-app-layout>

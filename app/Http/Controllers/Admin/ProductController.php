<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProductCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\Admin\QuickUpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * "Product & price" — the shop inventory. Admin + sellers.
 */
class ProductController extends Controller
{
    public const VIEWS = [
        'all' => 'All',
        'active' => 'On sale',
        'hidden' => 'Hidden',
        'low' => 'Low / sold out',
        'archived' => 'Archived',
    ];

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $view = array_key_exists((string) $request->query('view'), self::VIEWS) ? $request->query('view') : 'all';
        $category = ProductCategory::tryFrom((string) $request->query('category'));
        $search = trim((string) $request->query('q'));

        $products = Product::query()
            ->when($view === 'archived', fn ($q) => $q->onlyTrashed())
            ->when($view === 'active', fn ($q) => $q->where('is_active', true))
            ->when($view === 'hidden', fn ($q) => $q->where('is_active', false))
            ->when($view === 'low', fn ($q) => $q->lowStock())
            ->when($category, fn ($q) => $q->where('category', $category))
            ->search($search)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'view' => $view,
            'category' => $category,
            'search' => $search,
            'stats' => [
                'all' => Product::count(),
                'active' => Product::where('is_active', true)->count(),
                'hidden' => Product::where('is_active', false)->count(),
                'low' => Product::lowStock()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Product::class);

        return view('admin.products.form', [
            'product' => new Product([
                'is_active' => true,
                'ready_min_days' => 1,
                'ready_max_days' => 3,
                'stock' => 0,
            ]),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = new Product($this->fields($request));
        $product->slug = $this->uniqueSlug($product->name);
        $product->sort_order = (int) Product::withTrashed()->max('sort_order') + 1;

        if ($request->hasFile('image')) {
            $product->image = $this->storeImage($request->file('image'), $product->slug);
        }

        $product->save();

        Log::info('Product added', ['product' => $product->slug, 'price' => $product->base_price, 'by' => $request->user()->id]);

        return redirect()->route('admin.products.index')->with('status', "{$product->name} was added to the shop.");
    }

    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        return view('admin.products.form', ['product' => $product]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $oldPrice = $product->base_price;
        $product->fill($this->fields($request));

        if ($request->hasFile('image')) {
            $this->deleteImage($product);
            $product->image = $this->storeImage($request->file('image'), $product->slug);
        } elseif ($request->boolean('remove_image')) {
            $this->deleteImage($product);
            $product->image = null;
        }

        $product->save();
        $this->logPriceChange($product, $oldPrice, $request);

        return redirect()->route('admin.products.index')->with('status', "{$product->name} was saved.");
    }

    /** Price and stock changed right in the table. */
    public function quickUpdate(QuickUpdateProductRequest $request, Product $product): RedirectResponse
    {
        $oldPrice = $product->base_price;
        $product->base_price = $request->validated('base_price');

        if ($product->track_stock && $request->filled('stock')) {
            $product->stock = (int) $request->validated('stock');
        }

        $product->save();
        $this->logPriceChange($product, $oldPrice, $request);

        return back()->with('status', "{$product->name}: price and stock saved.");
    }

    public function toggleVisibility(Product $product): RedirectResponse
    {
        Gate::authorize('update', $product);

        $product->is_active = ! $product->is_active;
        $product->save();

        return back()->with('status', $product->is_active
            ? "{$product->name} is on sale again."
            : "{$product->name} is hidden from the shop.");
    }

    /** Archive (soft delete). Old orders keep their copy of the name and price. */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        $product->delete();
        Log::info('Product archived', ['product' => $product->slug, 'by' => request()->user()->id]);

        return redirect()->route('admin.products.index')->with('status', "{$product->name} was archived. You can restore it from “Archived”.");
    }

    public function restore(Product $product): RedirectResponse
    {
        Gate::authorize('restore', $product);

        $product->restore();

        return redirect()->route('admin.products.index', ['view' => 'archived'])->with('status', "{$product->name} was restored.");
    }

    /** @return array<string, mixed> */
    private function fields(ProductRequest $request): array
    {
        $data = $request->safe()->except(['image', 'remove_image']);
        $data['stock'] = $data['track_stock'] ? (int) ($data['stock'] ?? 0) : 0;

        return $data;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;

        for ($i = 2; Product::withTrashed()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }

    private function storeImage(UploadedFile $file, string $slug): string
    {
        // Random name, so a new photo is never cached as the old one.
        return $file->storeAs('products', $slug.'-'.Str::lower(Str::random(8)).'.'.$file->extension(), 'public');
    }

    /** Only photos uploaded here are deleted — seeded photos in public/images stay. */
    private function deleteImage(Product $product): void
    {
        if ($product->hasUploadedImage()) {
            Storage::disk('public')->delete($product->image);
        }
    }

    private function logPriceChange(Product $product, mixed $oldPrice, Request $request): void
    {
        if ((float) $oldPrice !== (float) $product->base_price) {
            Log::info('Product price changed', [
                'product' => $product->slug,
                'from' => $oldPrice,
                'to' => $product->base_price,
                'by' => $request->user()->id,
            ]);
        }
    }
}

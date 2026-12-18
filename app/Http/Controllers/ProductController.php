<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductFilters;
use App\Http\Requests\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\RestockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    public function index(ProductFilters $request): View
    {
        return $this->listing($request, false);
    }

    public function archive(ProductFilters $request): View
    {
        return $this->listing($request, true);
    }

    private function listing(ProductFilters $request, bool $archived): View
    {
        $products = Product::with('category')
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->when($request->filled('q'), function ($query) use ($request) {
                $needle = $request->validated('q');
                $query->whereRaw('(instr(lower(name), lower(?)) > 0 OR instr(lower(sku), lower(?)) > 0)', [$needle, $needle]);
            })
            ->when($request->validated('category_id'), fn ($query, $id) => $query->where('category_id', $id))
            ->when($request->validated('status'), fn ($query, $status) => $query->status($status))
            ->orderBy('name')->orderBy('sku')->paginate(10)->appends($request->validated());
        $categories = Category::orderBy('name')->get();

        return view('products.index', compact('products', 'categories', 'archived'));
    }

    public function show(Request $request, Product $product, RestockService $restock): View
    {
        abort_if($product->trashed() && ! $request->user()->isOwner(), 404);
        $product->load('category');
        $recommendation = $restock->forProduct($product);
        $movements = $product->movements()->visibleTo($request->user())
            ->with(['user', 'product'])->latest()->orderByDesc('id')->paginate(10);

        return view('products.show', compact('product', 'movements', 'recommendation'));
    }

    public function create(): View
    {
        return $this->edit(new Product);
    }

    public function edit(Product $product): View
    {
        $categories = Category::orderBy('name')->get();
        $fixedUnit = $product->exists && $product->movements()->exists();

        return view('products.form', compact('product', 'categories', 'fixedUnit'));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = Product::create($request->validated());

        return to_route('products.show', $product)->with('success', 'Produk berhasil ditambahkan. Catat barang masuk untuk mengisi stok awal.');
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $current = Product::findOrFail($product->id);
            if ($current->unit !== $request->validated('unit') && $current->movements()->exists()) {
                throw ValidationException::withMessages([
                    'unit' => 'Satuan tidak dapat diubah karena produk sudah memiliki riwayat mutasi.',
                ]);
            }
            $current->update($request->validated());
        });

        return to_route('products.show', $product)->with('success', 'Perubahan produk berhasil disimpan.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if (Product::whereKey($product->id)->where('stock', 0)->delete() !== 1) {
            throw ValidationException::withMessages([
                'stock' => 'Hanya produk dengan stok nol yang dapat diarsipkan. Periksa stok terbaru.',
            ]);
        }

        return to_route('products.index')->with('success', 'Produk diarsipkan. Riwayat mutasi tetap tersimpan.');
    }

    public function restore(Product $product): RedirectResponse
    {
        abort_unless($product->trashed(), 404);
        $product->restore();

        return to_route('products.show', $product)->with('success', 'Produk dipulihkan dan dapat digunakan kembali.');
    }
}

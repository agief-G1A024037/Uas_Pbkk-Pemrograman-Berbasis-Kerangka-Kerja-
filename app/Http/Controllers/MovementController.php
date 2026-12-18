<?php

namespace App\Http\Controllers;

use App\Http\Requests\HistoryFilters;
use App\Http\Requests\MovementRequest;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MovementController extends Controller
{
    public function create(Request $request): View
    {
        $request->validate([
            'product_id' => ['nullable', 'integer', 'min:1'],
            'type' => ['nullable', 'in:IN,OUT'],
            'quantity' => ['nullable', 'integer', 'min:1'],
        ]);
        $products = Product::orderBy('name')->orderBy('sku')->get();

        return view('movements.create', compact('products'));
    }

    public function store(MovementRequest $request, StockService $stocks): RedirectResponse
    {
        $movement = $stocks->record($request->user(), $request->validated());
        $product = $movement->product;
        $direction = $movement->type === 'IN' ? 'masuk' : 'keluar';
        $message = $movement->wasRecentlyCreated
            ? "{$movement->quantity} {$product->unit} {$direction}. Stok tersisa {$movement->stock_after} {$product->unit}."
            : 'Mutasi ini sudah tercatat. Stok tidak diubah lagi.';

        if ($product->trashed()) {
            return to_route('movements.show', $movement)->with('success', $message);
        }

        return to_route('products.show', $product)->with('success', $message);
    }

    public function index(HistoryFilters $request): View
    {
        $user = $request->user();
        $movements = StockMovement::visibleTo($user)
            ->with(['product', 'user'])
            ->when($request->validated('product_id'), fn ($query, $id) => $query->where('product_id', $id))
            ->when($request->validated('type'), fn ($query, $type) => $query->where('type', $type))
            ->when($request->validated('start'), fn ($query, $day) => $query
                ->where('created_at', '>=', Carbon::parse($day, 'Asia/Jakarta')->startOfDay()->utc()))
            ->when($request->validated('end'), fn ($query, $day) => $query
                ->where('created_at', '<', Carbon::parse($day, 'Asia/Jakarta')->addDay()->startOfDay()->utc()))
            ->latest()->orderByDesc('id')->paginate(10)->appends($request->validated());

        // Produk arsip hanya muncul di filter jika pengguna punya riwayat yang sah.
        $products = Product::withTrashed()
            ->whereNull('deleted_at')
            ->orWhereHas('movements', fn ($query) => $query->visibleTo($user))
            ->orderBy('name')->orderBy('sku')->get();

        return view('movements.index', compact('movements', 'products'));
    }

    public function show(Request $request, int $movement): View
    {
        $movement = StockMovement::visibleTo($request->user())
            ->with(['user', 'product'])->findOrFail($movement);

        return view('movements.show', compact('movement'));
    }
}

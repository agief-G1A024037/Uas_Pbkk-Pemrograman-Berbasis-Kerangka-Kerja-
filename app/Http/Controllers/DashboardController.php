<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Services\RestockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request, RestockService $restock): View
    {
        $counts = [];
        foreach (Product::STATUSES as $status) {
            $counts[$status] = Product::status($status)->count();
        }
        $counts['total'] = array_sum($counts);
        $queue = $restock->queue(5);
        $movements = StockMovement::visibleTo($request->user())
            ->with(['product', 'user'])
            ->latest()->orderByDesc('id')->limit(5)->get();

        return view('dashboard', compact('counts', 'queue', 'movements'));
    }
}

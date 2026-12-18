<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\RestockService;
use Illuminate\Contracts\View\View;

class RestockController extends Controller
{
    public function __invoke(RestockService $restock): View
    {
        $queue = $restock->queue();
        $hasProducts = $queue->isNotEmpty() || Product::exists();

        return view('restock.index', compact('queue', 'hasProducts'));
    }
}

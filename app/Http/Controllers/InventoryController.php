<?php

namespace App\Http\Controllers;

use App\Models\StockMovement;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        $movements = StockMovement::with(['product.unit', 'user'])
            ->latest()
            ->paginate(25);

        return view('inventory.index', compact('movements'));
    }
}

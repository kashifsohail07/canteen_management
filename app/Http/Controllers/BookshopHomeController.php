<?php

namespace App\Http\Controllers;

use App\Models\BookshopItem;
use App\Models\BookshopSale;
use App\Support\Money;
use Illuminate\View\View;

class BookshopHomeController extends Controller
{
    public function index(): View
    {
        $today = now()->toDateString();
        $sales = BookshopSale::query()
            ->with('items')
            ->whereDate('business_date', $today)
            ->latest('id')
            ->get();

        $todayTotal = '0.00';
        foreach ($sales as $sale) {
            $todayTotal = Money::add($todayTotal, $sale->total_amount);
        }

        return view('bookshop.home', [
            'sales' => $sales,
            'todayTotal' => $todayTotal,
            'itemCount' => BookshopItem::where('is_active', true)->count(),
            'stockCount' => (int) BookshopItem::where('is_active', true)->sum('quantity'),
            'outOfStock' => BookshopItem::where('is_active', true)->where('quantity', '<=', 0)->count(),
        ]);
    }
}

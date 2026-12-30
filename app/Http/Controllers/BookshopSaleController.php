<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookshopSaleRequest;
use App\Models\BookshopItem;
use App\Models\BookshopSale;
use App\Services\BookshopSaleService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookshopSaleController extends Controller
{
    public function __construct(private BookshopSaleService $sales) {}

    public function create(): View
    {
        $items = BookshopItem::query()
            ->where('is_active', true)
            ->where('quantity', '>', 0)
            ->orderBy('name')
            ->get()
            ->map(fn (BookshopItem $item) => [
                'id' => $item->id,
                'name' => $item->specSummary() ? $item->name.' · '.$item->specSummary() : $item->name,
                'details' => $item->specSummary(),
                'quantity' => $item->quantity,
                'sale_price' => $item->sale_price !== null ? Money::of($item->sale_price) : '0.00',
                'category' => $item->category->label(),
            ])
            ->values();

        return view('bookshop.sale', [
            'catalog' => $items,
        ]);
    }

    public function store(StoreBookshopSaleRequest $request): RedirectResponse
    {
        $sale = $this->sales->record($request->validated(), $request->user());

        return redirect()
            ->route('bookshop.home')
            ->with('success', 'Sale save: '.Money::format($sale->total_amount).' · stock update ho gaya.');
    }

    public function show(BookshopSale $bookshopSale): View
    {
        $bookshopSale->load('items');

        return view('bookshop.sale-show', [
            'sale' => $bookshopSale,
        ]);
    }
}

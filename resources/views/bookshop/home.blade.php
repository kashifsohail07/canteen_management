@extends('layouts.app')

@section('title', 'Bookshop')

@use('App\Support\Money')

@section('content')
<x-page-header title="Bookshop" sub="Daily sales and inventory" :back="route('home')" />

<section class="hero-cash">
    <div class="label"><i class="bi bi-cash-coin"></i> Today's sales</div>
    <div class="amount">{{ Money::format($todayTotal) }}</div>
    <div class="meta">
        <span class="hero-pill">{{ $sales->count() }} {{ $sales->count() === 1 ? 'sale' : 'sales' }}</span>
        <span class="hero-pill">{{ $stockCount }} pcs stock</span>
        @if ($outOfStock)
            <span class="hero-pill warn">{{ $outOfStock }} out of stock</span>
        @endif
    </div>
</section>

<div class="dash-actions bookshop-dash">
    <a href="{{ route('bookshop.sales.create') }}" class="dash-action da-sale">
        <i class="bi bi-cash-coin"></i>
        <span>Add Sale</span>
    </a>
    <a href="{{ route('bookshop-inventory.create') }}" class="dash-action da-mall">
        <i class="bi bi-plus-lg"></i>
        <span>Add Stock</span>
    </a>
    <a href="{{ route('bookshop-inventory.index') }}" class="dash-action da-pay">
        <i class="bi bi-box-seam"></i>
        <span>Inventory</span>
    </a>
    <a href="{{ route('bookshop-schools.index') }}" class="dash-action da-mall">
        <i class="bi bi-building"></i>
        <span>Schools</span>
    </a>
</div>

<div class="section-title">
    <span>Today's sales</span>
    <small>{{ $itemCount }} items</small>
</div>

@if ($sales->isEmpty())
    <div class="act-list">
        <div class="empty">
            <i class="bi bi-bag"></i>
            <div class="fw-bold text-dark">No sales today</div>
            <div class="small">Saving a sale reduces stock automatically.</div>
        </div>
    </div>
@else
    <div class="list-card">
        @foreach ($sales as $sale)
            <a href="{{ route('bookshop.sales.show', $sale) }}" class="list-row">
                <div class="grow">
                    <div class="name">{{ $sale->items->pluck('item_name')->take(2)->implode(', ') }}{{ $sale->items->count() > 2 ? '…' : '' }}</div>
                    <div class="meta">{{ $sale->created_at->format('h:i A') }} · {{ $sale->items->sum('quantity') }} pcs</div>
                </div>
                <div class="val">{{ Money::format($sale->total_amount) }}</div>
            </a>
        @endforeach
    </div>
@endif
@endsection

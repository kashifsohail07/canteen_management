@extends('layouts.app')

@section('title', 'Bookshop Inventory')

@use('App\Support\Money')

@section('content')
<x-page-header title="Bookshop Inventory" sub="Books, copies, uniform, sweater, shoes, stationery" :back="route('bookshop.home')">
    <a href="{{ route('bookshop-inventory.create') }}" class="btn-xl btn-sm-x btn-blue"><i class="bi bi-plus-lg"></i> Add</a>
</x-page-header>

<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('bookshop-inventory.sample', array_filter(['category' => $category !== 'all' ? $category : null])) }}" class="btn-xl btn-sm-x btn-outline-x">
        <i class="bi bi-filetype-csv"></i> Sample CSV
    </a>
    <a href="{{ route('bookshop-inventory.import') }}" class="btn-xl btn-sm-x btn-outline-x">
        <i class="bi bi-upload"></i> Import CSV
    </a>
    <a href="{{ route('bookshop-inventory.report', array_filter(['q' => $q ?: null, 'category' => $category !== 'all' ? $category : null, 'filter' => $filter !== 'all' ? $filter : null])) }}" class="btn-xl btn-sm-x btn-blue">
        <i class="bi bi-file-earmark-pdf"></i> PDF Report
    </a>
</div>

<section class="owed-card" aria-label="Inventory summary">
    <div class="owed-card-icon"><i class="bi bi-box-seam-fill"></i></div>
    <div class="owed-card-body">
        <span class="owed-card-label">Stock items</span>
        <strong class="owed-card-amount">{{ $itemCount }}</strong>
        <small class="owed-card-meta">
            {{ $stockCount }} pcs total
            @if ($outOfStock)
                · {{ $outOfStock }} out of stock
            @endif
        </small>
    </div>
</section>

<form method="GET" action="{{ route('bookshop-inventory.index') }}" class="search-bar">
    <i class="bi bi-search"></i>
    <input type="search" name="q" value="{{ $q }}" class="form-control-x" placeholder="Search item…" autocomplete="off">
    @if ($category !== 'all')<input type="hidden" name="category" value="{{ $category }}">@endif
    @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
</form>

<div class="filter-tabs scroll">
    <a href="{{ route('bookshop-inventory.index', array_filter(['q' => $q, 'filter' => $filter !== 'all' ? $filter : null])) }}" class="{{ $category === 'all' ? 'on' : '' }}">All</a>
    @foreach ($categories as $cat)
        <a href="{{ route('bookshop-inventory.index', array_filter(['q' => $q, 'category' => $cat->value, 'filter' => $filter !== 'all' ? $filter : null])) }}"
           class="{{ $category === $cat->value ? 'on' : '' }}">{{ $cat->label() }}</a>
    @endforeach
</div>

<div class="filter-tabs">
    <a href="{{ route('bookshop-inventory.index', array_filter(['q' => $q, 'category' => $category !== 'all' ? $category : null])) }}" class="{{ $filter === 'all' ? 'on' : '' }}">All stock</a>
    <a href="{{ route('bookshop-inventory.index', array_filter(['q' => $q, 'category' => $category !== 'all' ? $category : null, 'filter' => 'low'])) }}" class="{{ $filter === 'low' ? 'on' : '' }}">Out of stock</a>
    <a href="{{ route('bookshop-inventory.index', array_filter(['q' => $q, 'category' => $category !== 'all' ? $category : null, 'filter' => 'inactive'])) }}" class="{{ $filter === 'inactive' ? 'on' : '' }}">Inactive</a>
</div>

@if ($items->isEmpty())
    <div class="act-list">
        <div class="empty">
            <i class="bi bi-box-seam"></i>
            <div class="fw-bold text-dark">No inventory yet</div>
            <div class="small text-muted mb-2">Add books, copies, uniform, sweater, shoes, or stationery.</div>
            <a href="{{ route('bookshop-inventory.create') }}" class="btn-xl btn-sm-x btn-blue mt-2">Add Item</a>
        </div>
    </div>
@else
    <div class="list-card">
        @foreach ($items as $item)
            <a href="{{ route('bookshop-inventory.show', $item) }}" class="list-row">
                @if ($item->hasImage())
                    <img class="inv-thumb" src="{{ route('bookshop-inventory.image', $item) }}" alt="{{ $item->name }}" loading="lazy">
                @else
                    <span class="inv-thumb inv-thumb-fallback"><i class="bi {{ $item->category->icon() }}"></i></span>
                @endif
                <div class="grow">
                    <div class="name text-truncate">{{ $item->name }}
                        @unless ($item->is_active)<span class="badge-soft red ms-1">Inactive</span>@endunless
                    </div>
                    <div class="meta">
                        {{ $item->category->label() }}
                        @if ($item->specSummary()) · {{ $item->specSummary() }}@endif
                    </div>
                </div>
                <div class="val {{ $item->isOutOfStock() ? 'text-owed' : '' }}">
                    {{ $item->quantity }}
                    <div class="meta">{{ $item->isOutOfStock() ? 'Out' : 'pcs' }}</div>
                    @if ($item->sale_price !== null)
                        <div class="meta">{{ Money::format($item->sale_price) }}</div>
                    @endif
                </div>
            </a>
        @endforeach
    </div>
    <div class="d-flex justify-content-center">{{ $items->links() }}</div>
@endif
@endsection

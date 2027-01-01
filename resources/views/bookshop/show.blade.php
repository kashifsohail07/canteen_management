@extends('layouts.app')

@section('title', $item->name)

@use('App\Support\Money')

@section('content')
<x-page-header :title="$item->name" :sub="$item->category->label().($item->specSummary() ? ' · '.$item->specSummary() : '')" :back="route('bookshop-inventory.index')">
    <a href="{{ route('bookshop-inventory.edit', $item) }}" class="back-btn" aria-label="Edit"><i class="bi bi-pencil-fill"></i></a>
</x-page-header>

@if ($item->hasImage())
    <a href="{{ route('bookshop-inventory.image', $item) }}" target="_blank" rel="noopener" class="photo-preview d-block mb-3">
        <img src="{{ route('bookshop-inventory.image', $item) }}" alt="{{ $item->name }}" loading="lazy">
    </a>
    <div class="field-hint mb-3">Tap photo to open full size.</div>
@else
    <div class="card-x text-center mb-3">
        <i class="bi {{ $item->category->icon() }} fs-1 text-primary"></i>
        <div class="small text-muted mt-1">No photo yet. Add one from Edit.</div>
    </div>
@endif

<section class="hero-cash {{ $item->isOutOfStock() ? 'inv-empty-hero' : '' }}">
    <div class="label">
        <i class="bi bi-box-seam-fill"></i> Quantity
        @unless ($item->is_active)<span class="badge-soft red ms-1">Inactive</span>@endunless
    </div>
    <div class="amount">{{ $item->quantity }} <small class="fs-6">pcs</small></div>
    <div class="meta">
        <span class="hero-pill"><i class="bi {{ $item->category->icon() }}"></i> {{ $item->category->label() }}</span>
        @if ($item->isOutOfStock())
            <span class="hero-pill warn"><i class="bi bi-exclamation-triangle"></i> Out of stock</span>
        @endif
    </div>
</section>

<div class="card-x">
    <div class="kv"><span>Category</span><span>{{ $item->category->label() }}</span></div>
    @if ($item->usesApparelSpecs() || $item->usesShoeSpecs())
        @if ($item->gender)
            <div class="kv"><span>Gender</span><span>{{ $item->gender->label() }}</span></div>
        @endif
        @if ($item->uniform_type)
            <div class="kv"><span>Type</span><span>{{ $item->uniform_type->label() }}</span></div>
        @endif
        @if ($item->size_group)
            <div class="kv"><span>Kids / Adult</span><span>{{ $item->size_group->label() }}</span></div>
        @endif
        @if ($item->quality)
            <div class="kv"><span>Quality</span><span>{{ $item->quality->label() }}</span></div>
        @endif
        @if ($item->size)
            <div class="kv"><span>Size</span><span>{{ $item->size }}</span></div>
        @endif
        @if ($item->school)
            <div class="kv"><span>School</span><span>{{ $item->school }}</span></div>
        @endif
    @elseif ($item->details)
        <div class="kv"><span>{{ $item->category->usesClass() ? 'Class' : 'Details' }}</span><span>{{ $item->details }}</span></div>
    @endif
    <div class="kv">
        <span>Cost price</span>
        @if ($item->cost_price !== null)
            <span class="cost-secret-view" x-data="{ show: false }">
                <span x-show="!show">••••</span>
                <span x-cloak x-show="show">{{ Money::format($item->cost_price) }}</span>
                <button type="button" class="cost-eye" @click="show = !show"
                        :aria-label="show ? 'Hide cost price' : 'Show cost price'"
                        :title="show ? 'Hide cost price' : 'Show cost price'">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </span>
        @else
            <span>—</span>
        @endif
    </div>
    <div class="kv"><span>Sale price</span><span>{{ $item->sale_price !== null ? Money::format($item->sale_price) : '—' }}</span></div>
    @if ($item->creator)
        <div class="kv"><span>Added by</span><span>{{ $item->creator->name }}</span></div>
    @endif
</div>

@if ($item->notes)
    <div class="card-x small"><i class="bi bi-sticky text-muted"></i> {{ $item->notes }}</div>
@endif

<a href="{{ route('bookshop-inventory.edit', $item) }}" class="btn-xl btn-blue w-100 mb-3"><i class="bi bi-pencil-fill"></i> Edit item</a>

@if ($isAdmin)
    <form method="POST" action="{{ route('bookshop-inventory.destroy', $item) }}"
          onsubmit="return confirm('Delete {{ addslashes($item->name) }}?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-xl btn-sm-x btn-danger-soft w-100"><i class="bi bi-trash-fill"></i> Delete item</button>
    </form>
@endif
@endsection

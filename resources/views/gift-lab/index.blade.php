@extends('layouts.app')

@section('title', 'Gift Lab Orders')

@use('App\Support\Money')

@section('content')
<x-page-header title="Orders" sub="Advance, remaining, delivery" :back="route('gift-lab.home')">
    <a href="{{ route('gift-lab.create') }}" class="btn-xl btn-sm-x btn-blue"><i class="bi bi-plus-lg"></i> Add</a>
</x-page-header>

<form method="GET" action="{{ route('gift-lab.index') }}" class="search-bar">
    <i class="bi bi-search"></i>
    <input type="search" name="q" value="{{ $q }}" class="form-control-x" placeholder="Search customer…" autocomplete="off">
    @if ($filter !== 'pending')<input type="hidden" name="filter" value="{{ $filter }}">@endif
</form>

<div class="filter-tabs scroll">
    <a href="{{ route('gift-lab.index', array_filter(['q' => $q, 'filter' => 'pending'])) }}" class="{{ $filter === 'pending' ? 'on' : '' }}">Pending</a>
    <a href="{{ route('gift-lab.index', array_filter(['q' => $q, 'filter' => 'today'])) }}" class="{{ $filter === 'today' ? 'on' : '' }}">Today</a>
    <a href="{{ route('gift-lab.index', array_filter(['q' => $q, 'filter' => 'delivery'])) }}" class="{{ $filter === 'delivery' ? 'on' : '' }}">Delivery</a>
    <a href="{{ route('gift-lab.index', array_filter(['q' => $q, 'filter' => 'delivered'])) }}" class="{{ $filter === 'delivered' ? 'on' : '' }}">Delivered</a>
    <a href="{{ route('gift-lab.index', array_filter(['q' => $q, 'filter' => 'all'])) }}" class="{{ $filter === 'all' ? 'on' : '' }}">All</a>
</div>

@if ($orders->isEmpty())
    <div class="act-list">
        <div class="empty">
            <i class="bi bi-gift"></i>
            <div class="fw-bold text-dark">No orders</div>
            <a href="{{ route('gift-lab.create') }}" class="btn-xl btn-sm-x btn-blue mt-2">Add Order</a>
        </div>
    </div>
@else
    <div class="list-card">
        @foreach ($orders as $order)
            <a href="{{ route('gift-lab.show', $order) }}" class="list-row">
                @if ($order->hasImage())
                    <img class="inv-thumb" src="{{ route('gift-lab.image', $order) }}" alt="{{ $order->customer_name }}" loading="lazy">
                @else
                    <span class="inv-thumb inv-thumb-fallback"><i class="bi bi-gift"></i></span>
                @endif
                <div class="grow">
                    <div class="name">
                        {{ $order->customer_name }}
                        @if ($order->isDelivered())
                            <span class="badge-soft green ms-1">Delivered</span>
                        @endif
                    </div>
                    <div class="meta">Delivery {{ $order->deliveryLabel() }}@unless ($order->isDelivered()) · {{ $order->status->label() }}@endunless</div>
                </div>
                <div class="val">
                    {{ Money::format($order->remaining_amount) }}
                    <div class="meta">remaining</div>
                </div>
            </a>
        @endforeach
    </div>
    <div class="d-flex justify-content-center">{{ $orders->links() }}</div>
@endif
@endsection

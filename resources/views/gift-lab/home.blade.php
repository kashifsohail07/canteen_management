@extends('layouts.app')

@section('title', 'My Gift Lab')

@use('App\Support\Money')

@section('content')
<div x-data="{ deliveryPopup: {{ ! empty($showDeliveryPopup) ? 'true' : 'false' }} }"
     @if (! empty($showDeliveryPopup))
     x-init="if (deliveryPopup && window.Notification && Notification.permission === 'default') { Notification.requestPermission().then((perm) => { if (perm === 'granted') { new Notification('Aaj delivery lazmi hai', { body: '{{ $dueToday->count() }} order(s) must be delivered today.' }); } }); } else if (deliveryPopup && window.Notification && Notification.permission === 'granted') { new Notification('Aaj delivery lazmi hai', { body: '{{ $dueToday->count() }} order(s) must be delivered today.' }); }"
     @endif
     @keydown.escape.window="deliveryPopup = false">
@if (! empty($showDeliveryPopup))
<div x-show="deliveryPopup" class="sheet-backdrop" @click="deliveryPopup = false"></div>
<div x-show="deliveryPopup" class="sheet" role="dialog" aria-modal="true" aria-label="Today deliveries"
     @click.stop>
    <div class="grabber"></div>
    <h3>Aaj delivery lazmi hai</h3>
    <p class="small text-muted mb-2">{{ $dueToday->count() }} order{{ $dueToday->count() === 1 ? '' : 's' }} aaj deliver karne hain.</p>
    <div class="list-card mb-3">
        @foreach ($dueToday as $order)
            <a href="{{ route('gift-lab.show', $order) }}" class="list-row">
                @if ($order->hasImage())
                    <img class="inv-thumb" src="{{ route('gift-lab.image', $order) }}" alt="{{ $order->customer_name }}" loading="lazy">
                @else
                    <span class="inv-thumb inv-thumb-fallback"><i class="bi bi-gift"></i></span>
                @endif
                <div class="grow">
                    <div class="name">{{ $order->customer_name }}</div>
                    <div class="meta">{{ $order->deliveryLabel() }} · {{ $order->details ?: 'Order' }}</div>
                </div>
                <div class="val">{{ Money::format($order->remaining_amount) }}</div>
            </a>
        @endforeach
    </div>
    <button type="button" class="btn-xl btn-blue w-100" @click="deliveryPopup = false">OK</button>
</div>
@endif

<x-page-header title="My Gift Lab" sub="Online orders ka daily hisab" :back="route('home')" />

<section class="hero-cash">
    <div class="label"><i class="bi bi-gift-fill"></i> Remaining lena hai</div>
    <div class="amount">{{ Money::format($remainingTotal) }}</div>
    <div class="meta">
        <span class="hero-pill">{{ $pendingCount }} pending</span>
        <span class="hero-pill">{{ $todayOrders->count() }} aaj ke orders</span>
    </div>
</section>

<div class="dash-actions">
    <a href="{{ route('gift-lab.create') }}" class="dash-action da-sale">
        <i class="bi bi-plus-lg"></i>
        <span>New Order</span>
    </a>
    <a href="{{ route('gift-lab.index') }}" class="dash-action da-mall">
        <i class="bi bi-bag-check"></i>
        <span>All Orders</span>
    </a>
    <a href="{{ route('gift-lab.index', ['filter' => 'delivery']) }}" class="dash-action da-pay">
        <i class="bi bi-truck"></i>
        <span>Delivery</span>
    </a>
</div>

@if ($dueToday->isNotEmpty())
    <div class="section-title"><span>Aaj delivery</span></div>
    <div class="list-card">
        @foreach ($dueToday as $order)
            <a href="{{ route('gift-lab.show', $order) }}" class="list-row">
                @if ($order->hasImage())
                    <img class="inv-thumb" src="{{ route('gift-lab.image', $order) }}" alt="{{ $order->customer_name }}" loading="lazy">
                @else
                    <span class="inv-thumb inv-thumb-fallback"><i class="bi bi-gift"></i></span>
                @endif
                <div class="grow">
                    <div class="name">{{ $order->customer_name }}</div>
                    <div class="meta">{{ $order->deliveryTimeLabel() ?: 'Time not set' }} · {{ $order->details ?: 'Order' }} · remaining {{ Money::format($order->remaining_amount) }}</div>
                </div>
                <div class="val">{{ Money::format($order->total_amount) }}</div>
            </a>
        @endforeach
    </div>
@endif

<div class="section-title"><span>Aaj ke orders</span></div>
@if ($todayOrders->isEmpty())
    <div class="act-list">
        <div class="empty">
            <i class="bi bi-gift"></i>
            <div class="fw-bold text-dark">Aaj koi order nahi</div>
        </div>
    </div>
@else
    <div class="list-card">
        @foreach ($todayOrders as $order)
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
                    <div class="meta">Advance {{ Money::format($order->advance_amount) }}@if (bccomp((string) ($order->paid_amount ?? 0), '0', 2) > 0) · Received {{ Money::format($order->paid_amount) }}@endif · Delivery {{ $order->delivery_date->format('d M') }}{{ $order->deliveryTimeLabel() ? ' '.$order->deliveryTimeLabel() : '' }}</div>
                </div>
                <div class="val">{{ Money::format($order->remaining_amount) }}
                    <div class="meta">remaining</div>
                </div>
            </a>
        @endforeach
    </div>
@endif
</div>
@endsection

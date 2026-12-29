@extends('layouts.app')

@section('title', $order->customer_name)

@use('App\Support\Money')

@section('content')
<x-page-header :title="$order->customer_name" :sub="$order->details ?: 'Gift Lab order'" :back="route('gift-lab.index')" />

@if ($order->hasImage())
    <a href="{{ route('gift-lab.image', $order) }}" target="_blank" rel="noopener" class="photo-preview d-block mb-3">
        <img src="{{ route('gift-lab.image', $order) }}" alt="{{ $order->customer_name }}" loading="lazy">
    </a>
@endif

<section class="hero-cash">
    <div class="label"><i class="bi bi-gift-fill"></i> Remaining</div>
    <div class="amount">{{ Money::format($order->remaining_amount) }}</div>
    <div class="meta">
        <span class="hero-pill">Total {{ Money::format($order->total_amount) }}</span>
        <span class="hero-pill">Advance {{ Money::format($order->advance_amount) }}</span>
        <span class="hero-pill"><i class="bi bi-truck"></i> {{ $order->deliveryLabel() }}</span>
        @if ($order->isDelivered())
            <span class="hero-pill"><i class="bi bi-check2-circle"></i> Delivered</span>
        @endif
    </div>
</section>

@if ($order->isPending())
    <div class="gift-order-actions">
        @if (bccomp((string) $order->remaining_amount, '0', 2) > 0)
            <form method="POST" action="{{ route('gift-lab.pay', $order) }}" class="gift-receive-form">
                @csrf
                <x-money-input name="amount" label="Receive amount" :value="$order->remaining_amount" compact />
                <button type="submit" class="btn-xl btn-save w-100"><i class="bi bi-cash-coin"></i> Receive</button>
            </form>
            <form method="POST" action="{{ route('gift-lab.pay', $order) }}">
                @csrf
                <input type="hidden" name="amount" value="{{ $order->remaining_amount }}">
                <button type="submit" class="btn-xl btn-save w-100"><i class="bi bi-check2-circle"></i> Mark as paid</button>
            </form>
        @endif
        <form method="POST" action="{{ route('gift-lab.deliver', $order) }}">
            @csrf
            <button type="submit" class="btn-xl btn-blue w-100"><i class="bi bi-truck"></i> Delivered</button>
        </form>
    </div>
@endif

<div class="gift-pay-table card-x">
    <div class="card-title">Payment</div>
    <table>
        <tbody>
            <tr>
                <th>Total</th>
                <td>{{ Money::format($order->total_amount) }}</td>
            </tr>
            <tr>
                <th>Advance</th>
                <td>{{ Money::format($order->advance_amount) }}</td>
            </tr>
            <tr>
                <th>Received</th>
                <td>{{ Money::format($order->paid_amount ?? 0) }}</td>
            </tr>
            <tr class="is-remaining">
                <th>Remaining</th>
                <td>{{ Money::format($order->remaining_amount) }}</td>
            </tr>
        </tbody>
    </table>
</div>

<div class="gift-pay-table card-x">
    <div class="card-title">Payment history</div>
    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Type</th>
                <th>Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($order->payments as $payment)
                <tr>
                    <td>{{ $payment->recorded_at->format('d M Y') }}</td>
                    <td><span class="badge-soft {{ $payment->entry_type === 'advance' ? 'blue' : 'green' }}">{{ $payment->label() }}</span></td>
                    <td>{{ Money::format($payment->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="text-muted">No payment recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="card-x">
    <div class="kv"><span>Order date</span><span>{{ $order->order_date->format('d M Y') }}</span></div>
    <div class="kv">
        <span>Status</span>
        <span>
            @if ($order->isDelivered())
                <span class="badge-soft green">Delivered</span>
            @else
                {{ $order->status->label() }}
            @endif
        </span>
    </div>
    @if ($order->phone)<div class="kv"><span>Phone</span><span>{{ $order->phone }}</span></div>@endif
    <div class="kv"><span>Delivery date</span><span>{{ $order->delivery_date->format('d M Y') }}</span></div>
    <div class="kv"><span>Delivery time</span><span>{{ $order->deliveryTimeLabel() ?: 'Not set' }}</span></div>
</div>

@if ($order->notes)
    <div class="card-x small"><i class="bi bi-sticky text-muted"></i> {{ $order->notes }}</div>
@endif
@endsection

@extends('layouts.app')

@section('title', 'Bookshop Sale')

@use('App\Support\Money')

@section('content')
<x-page-header title="Sale detail" :sub="$sale->business_date->format('d M Y')" :back="route('bookshop.home')" />

<section class="hero-cash">
    <div class="label"><i class="bi bi-cash-coin"></i> Sale total</div>
    <div class="amount">{{ Money::format($sale->total_amount) }}</div>
</section>

<div class="list-card">
    @foreach ($sale->items as $line)
        <div class="list-row">
            <div class="grow">
                <div class="name">{{ $line->item_name }}</div>
                <div class="meta">{{ $line->quantity }} × {{ Money::format($line->rate) }}</div>
            </div>
            <div class="val">{{ Money::format($line->line_total) }}</div>
        </div>
    @endforeach
</div>

@if ($sale->notes)
    <div class="card-x small"><i class="bi bi-sticky text-muted"></i> {{ $sale->notes }}</div>
@endif
@endsection

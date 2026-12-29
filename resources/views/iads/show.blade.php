@extends('layouts.app')

@section('title', $student->name)

@use('App\Support\Money')

@section('content')
<x-page-header :title="$student->name" :sub="$student->class_name ?: 'IADS student'" :back="route('iads.index')" />

<section class="hero-cash">
    <div class="label"><i class="bi bi-cash-coin"></i> Fees baqaya</div>
    <div class="amount">{{ Money::format($student->current_balance) }}</div>
    <div class="meta">
        <span class="hero-pill">Monthly {{ Money::format($student->monthly_fee) }}</span>
        @if ($student->phone)<span class="hero-pill">{{ $student->phone }}</span>@endif
    </div>
</section>

<form method="POST" action="{{ route('iads.charge', $student) }}" class="card-x">
    @csrf
    <div class="card-title">Is month ki fees charge</div>
    <div class="field">
        <label for="fee_month">Month</label>
        <input type="month" id="fee_month" name="fee_month" class="form-control-x" value="{{ old('fee_month', now()->format('Y-m')) }}">
    </div>
    <x-money-input name="amount" label="Amount" :value="$student->monthly_fee" />
    <button type="submit" class="btn-xl btn-blue w-100">Charge fees</button>
</form>

<form method="POST" action="{{ route('iads.pay', $student) }}" class="card-x">
    @csrf
    <div class="card-title">Fees receive</div>
    <x-money-input name="amount" id="pay_amount" label="Amount received" />
    <button type="submit" class="btn-xl btn-save w-100">Receive payment</button>
</form>

<div class="section-title"><span>History</span></div>
@if ($entries->isEmpty())
    <div class="act-list"><div class="empty"><div class="small">Abhi koi entry nahi.</div></div></div>
@else
    <div class="list-card">
        @foreach ($entries as $entry)
            <div class="list-row">
                <div class="grow">
                    <div class="name">{{ $entry->entry_type === 'charge' ? 'Fees charged' : 'Payment received' }}</div>
                    <div class="meta">{{ $entry->recorded_at->format('d M Y') }}{{ $entry->fee_month ? ' · '.$entry->fee_month : '' }}</div>
                </div>
                <div class="val">{{ Money::format($entry->amount) }}</div>
            </div>
        @endforeach
    </div>
    <div class="d-flex justify-content-center">{{ $entries->links() }}</div>
@endif
@endsection

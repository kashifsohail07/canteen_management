@extends('layouts.app')

@section('title', 'New Gift Lab Order')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="New Order" sub="Add photo, advance, delivery date and time" :back="route('gift-lab.home')" />

<form method="POST" action="{{ route('gift-lab.store') }}" enctype="multipart/form-data"
      x-data="{ submitting: false, total: '{{ old('total_amount', '') }}', advance: '{{ old('advance_amount', '0') }}' }"
      @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
    @csrf

    <div class="field">
        <label for="customer_name">Customer name</label>
        <input type="text" id="customer_name" name="customer_name" class="form-control-x" value="{{ old('customer_name') }}" maxlength="120" required autofocus>
    </div>
    <div class="field">
        <label for="phone">Phone (optional)</label>
        <input type="tel" id="phone" name="phone" class="form-control-x" value="{{ old('phone') }}" maxlength="30">
    </div>
    <div class="field">
        <label for="details">Order details</label>
        <input type="text" id="details" name="details" class="form-control-x" value="{{ old('details') }}" maxlength="200" placeholder="Gift box, cake, etc.">
    </div>

    <x-money-input name="total_amount" label="Total amount" x-model="total" />
    <x-money-input name="advance_amount" label="Advance diya" :required="false" x-model="advance" />

    <div class="mall-balance-sheet">
        <div class="vbs-row total">
            <span>Remaining</span>
            <b x-text="fmtMoney(Math.max(0, (Number(String(total).replace(/,/g,'')) || 0) - (Number(String(advance).replace(/,/g,'')) || 0)))"></b>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-7">
            <div class="field">
                <label for="delivery_date">Delivery date</label>
                <input type="date" id="delivery_date" name="delivery_date" class="form-control-x" value="{{ old('delivery_date', now()->toDateString()) }}" required>
            </div>
        </div>
        <div class="col-5">
            <div class="field">
                <label for="delivery_time">Delivery time</label>
                <input type="time" id="delivery_time" name="delivery_time" class="form-control-x" value="{{ old('delivery_time', '17:00') }}" required>
            </div>
        </div>
    </div>

    <div class="field" x-data="imageCapture()">
        <span class="field-label">Order photo (optional)</span>
        <div class="field-hint mb-2">Photo se pata chalega ke kaunsa order hai.</div>
        <div class="photo-preview" x-show="preview" x-cloak>
            <img :src="preview" alt="Order preview">
            <button type="button" class="remove" @click="clear()" aria-label="Remove photo"><i class="bi bi-x-lg"></i></button>
        </div>
        <div x-show="!preview" class="photo-actions">
            <label class="photo-drop mb-0" for="image" @click="$refs.file.setAttribute('capture', 'environment')">
                <i class="bi bi-camera-fill"></i>
                <span x-show="!busy">Take photo</span>
                <span x-show="busy" x-cloak>Compressing…</span>
            </label>
            <button type="button" class="btn-xl btn-sm-x btn-outline-x" @click="$refs.file.removeAttribute('capture'); $refs.file.click()">
                <i class="bi bi-images"></i> Gallery
            </button>
        </div>
        <input type="file" id="image" name="image" accept="image/*" capture="environment" class="d-none" x-ref="file" @change="pick($event)">
        <div class="field-hint" x-show="info" x-text="info" x-cloak></div>
        @error('image')<div class="field-error">{{ $message }}</div>@enderror
    </div>
    <div class="field">
        <label for="notes">Note (optional)</label>
        <textarea id="notes" name="notes" class="form-control-x" rows="2" maxlength="500">{{ old('notes') }}</textarea>
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-xl btn-save w-100" :class="{ disabled: submitting }"><i class="bi bi-check2-circle"></i> Save Order</button>
    </div>
</form>
@endsection

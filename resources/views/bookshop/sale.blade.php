@extends('layouts.app')

@section('title', 'Bookshop Sale')
@section('main_class', 'has-savebar')

@use('App\Support\Money')

@section('content')
<x-page-header title="Add Sale" sub="Select items. Stock updates automatically." :back="route('bookshop.home')" />

@if ($catalog->isEmpty())
    <div class="card-x text-center">
        <i class="bi bi-box-seam fs-1 text-primary"></i>
        <div class="fw-bold mt-1">Stock empty</div>
        <div class="small text-muted mb-3">Add inventory items before recording a sale.</div>
        <a href="{{ route('bookshop-inventory.create') }}" class="btn-xl btn-sm-x btn-blue">Add Inventory</a>
    </div>
@else
<form method="POST" action="{{ route('bookshop.sales.store') }}"
      x-data="bookshopSale(@js(['catalog' => $catalog, 'old' => old('items', [])]))"
      @submit="if (submitting || !lines.length) { $event.preventDefault() } else { submitting = true }">
    @csrf

    <div class="field">
        <label for="pick">Item</label>
        <select id="pick" class="form-control-x" x-model="picked">
            <option value="">Select item…</option>
            <template x-for="item in available" :key="item.id">
                <option :value="item.id" x-text="item.name + ' · ' + item.quantity + ' pcs · Rs. ' + item.sale_price"></option>
            </template>
        </select>
        <button type="button" class="btn-xl btn-sm-x btn-blue mt-2 w-100" @click="add()" :disabled="!picked">Add to sale</button>
    </div>

    <template x-for="(line, index) in lines" :key="line.id">
        <div class="card-x">
            <input type="hidden" :name="'items['+index+'][bookshop_item_id]'" :value="line.id">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <div class="fw-bold" x-text="line.name"></div>
                    <div class="small text-muted" x-text="'Stock ' + line.stock + ' pcs'"></div>
                </div>
                <button type="button" class="btn-xl btn-sm-x btn-ghost" @click="remove(index)">Remove</button>
            </div>
            <div class="row g-2 mt-1">
                <div class="col-6">
                    <label class="field-label">Qty</label>
                    <input type="text" inputmode="numeric" class="form-control-x" data-money
                           :name="'items['+index+'][quantity]'" x-model="line.quantity">
                </div>
                <div class="col-6">
                    <label class="field-label">Rate</label>
                    <input type="text" inputmode="decimal" class="form-control-x" data-money
                           :name="'items['+index+'][rate]'" x-model="line.rate">
                </div>
            </div>
            <div class="line-total-bar mt-2">
                <span>Line</span>
                <b x-text="fmt(lineTotal(line))"></b>
            </div>
        </div>
    </template>

    <div class="mall-balance-sheet" x-show="lines.length" x-cloak>
        <div class="vbs-row total">
            <span>Total sale</span>
            <b x-text="fmt(total)"></b>
        </div>
    </div>

    <div class="field">
        <label for="notes">Note (optional)</label>
        <input type="text" id="notes" name="notes" class="form-control-x" maxlength="500" value="{{ old('notes') }}">
    </div>

    <div class="save-bar">
        <button type="submit" class="btn-xl btn-save w-100" :class="{ disabled: submitting || !lines.length }">
            <i class="bi bi-check2-circle"></i> Save Sale
        </button>
    </div>
</form>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('bookshopSale', (cfg = {}) => ({
        catalog: cfg.catalog || [],
        picked: '',
        submitting: false,
        lines: (cfg.old || []).map((row) => {
            const item = (cfg.catalog || []).find((c) => String(c.id) === String(row.bookshop_item_id));
            return item ? { id: item.id, name: item.name, stock: item.quantity, quantity: row.quantity || '1', rate: row.rate || item.sale_price } : null;
        }).filter(Boolean),
        get available() {
            const used = this.lines.map((l) => l.id);
            return this.catalog.filter((item) => !used.includes(item.id));
        },
        add() {
            const item = this.catalog.find((c) => String(c.id) === String(this.picked));
            if (!item) return;
            this.lines.push({ id: item.id, name: item.name, stock: item.quantity, quantity: '1', rate: item.sale_price });
            this.picked = '';
        },
        remove(index) { this.lines.splice(index, 1); },
        lineTotal(line) {
            return (Number(line.quantity) || 0) * (Number(line.rate) || 0);
        },
        get total() {
            return this.lines.reduce((sum, line) => sum + this.lineTotal(line), 0);
        },
        fmt(n) { return window.fmtMoney ? window.fmtMoney(n) : ('Rs. ' + n); },
    }));
});
</script>
@endpush

@extends('layouts.app')

@section('title', 'Add Inventory')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="Add Inventory" sub="Add a bookshop item" :back="route('bookshop-inventory.index')" />

<form method="POST" action="{{ route('bookshop-inventory.store') }}" enctype="multipart/form-data"
      x-data="{ submitting: false }"
      @submit="
        const cat = $el.querySelector('input[name=category]:checked')?.value;
        if (cat === 'sweater' || cat === 'uniform' || cat === 'shoes') {
          $el.querySelectorAll('[name=gender], [name=quality], [name=size_group], [name=uniform_type], [name=bookshop_school_id]').forEach((el) => { el.disabled = false; });
          const sizeEl = $el.querySelector('#size');
          if (sizeEl) sizeEl.disabled = false;
        }
        if (cat === 'books') {
          const classEl = $el.querySelector('#book_class');
          if (classEl) classEl.disabled = false;
        }
        if (cat === 'copies' || cat === 'stationery') {
          const detailsEl = $el.querySelector('#details');
          if (detailsEl) detailsEl.disabled = false;
        }
        if (submitting) { $event.preventDefault() } else { submitting = true }
      ">
    @csrf

    @include('bookshop._form')

    <div class="save-bar">
        <div class="row-btns">
            <button type="submit" class="btn-xl btn-save w-100" :class="{ disabled: submitting }">
                <span x-show="!submitting"><i class="bi bi-check2-circle"></i> Save Item</span>
                <span x-show="submitting" x-cloak>Saving…</span>
            </button>
        </div>
    </div>
</form>
@endsection

@extends('layouts.app')

@section('title', 'Edit Inventory')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="Edit Inventory" :sub="$item->name" :back="route('bookshop-inventory.show', $item)" />

<form method="POST" action="{{ route('bookshop-inventory.update', $item) }}" enctype="multipart/form-data"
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
    @method('PUT')

    @include('bookshop._form', ['item' => $item])

    <label class="check-x mb-3">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active))>
        <span>Active</span>
    </label>

    <div class="save-bar">
        <div class="row-btns">
            <button type="submit" class="btn-xl btn-save" :class="{ disabled: submitting }"><i class="bi bi-check2-circle"></i> Update</button>
        </div>
    </div>
</form>

@if ($isAdmin)
    <form method="POST" action="{{ route('bookshop-inventory.destroy', $item) }}" class="mt-3"
          onsubmit="return confirm('Delete {{ addslashes($item->name) }}?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn-xl btn-sm-x btn-danger-soft w-100"><i class="bi bi-trash-fill"></i> Delete item</button>
    </form>
@endif
@endsection

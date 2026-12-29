@extends('layouts.app')

@section('title', 'Add Inventory')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="Add Inventory" sub="Bookshop item + photo" :back="route('bookshop-inventory.index')" />

<form method="POST" action="{{ route('bookshop-inventory.store') }}" enctype="multipart/form-data"
      x-data="{ submitting: false }"
      @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
    @csrf

    @include('bookshop._form')

    <div class="save-bar">
        <div class="row-btns save-split">
            <button type="submit" name="next" value="0" class="btn-xl btn-save" :class="{ disabled: submitting }">
                <span x-show="!submitting"><i class="bi bi-check2-circle"></i> Save Item</span>
                <span x-show="submitting" x-cloak>Saving…</span>
            </button>
            <button type="submit" name="next" value="1" class="btn-xl btn-next" :class="{ disabled: submitting }">
                <span x-show="!submitting"><i class="bi bi-arrow-repeat"></i> Save & Next</span>
                <span x-show="submitting" x-cloak>…</span>
            </button>
        </div>
    </div>
</form>
@endsection

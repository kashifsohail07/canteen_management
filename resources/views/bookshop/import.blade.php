@extends('layouts.app')

@section('title', 'Import Inventory')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="Import Inventory" sub="Upload a CSV file for books, copies, uniform, sweater, shoes, or stationery" :back="route('bookshop-inventory.index')" />

<div class="card-x mb-3">
    <div class="fw-bold mb-1">CSV format</div>
    <div class="small text-muted mb-2">Download a sample, fill the rows, then upload the same columns.</div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('bookshop-inventory.sample') }}" class="btn-xl btn-sm-x btn-outline-x">
            <i class="bi bi-filetype-csv"></i> All categories
        </a>
        @foreach ($categories as $cat)
            <a href="{{ route('bookshop-inventory.sample', ['category' => $cat->value]) }}" class="btn-xl btn-sm-x btn-ghost">
                {{ $cat->label() }}
            </a>
        @endforeach
    </div>
</div>

<div class="card-x mb-3 small">
    <div class="fw-bold mb-2">Allowed values</div>
    <div>Books class: Mont Beginners, Mont Advance, Prep, Class 1 to Class 12.</div>
    <div>Uniform / sweater size: even numbers 16 to 50. School name is required.</div>
    <div>Shoes: Kids sizes 6 to 13, Adult sizes 1 to 12. Quality: normal or high.</div>
    <div>Gender: boys or girls. Existing matching stock is restocked.</div>
</div>

@if (session('import_failed'))
    <div class="card-x mb-3">
        <div class="fw-bold mb-2">Rows that could not be imported</div>
        @foreach (session('import_failed') as $failure)
            <div class="small text-danger">Row {{ $failure['row'] }}: {{ $failure['message'] }}</div>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('bookshop-inventory.import.store') }}" enctype="multipart/form-data"
      x-data="{ submitting: false }"
      @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
    @csrf
    <div class="field">
        <label for="file">CSV file</label>
        <input type="file" id="file" name="file" class="form-control-x @error('file') is-invalid @enderror" accept=".csv,text/csv" required>
        @error('file')<div class="field-error">{{ $message }}</div>@enderror
    </div>
    <div class="save-bar">
        <div class="row-btns">
            <button type="submit" class="btn-xl btn-save w-100" :class="{ disabled: submitting }">
                <span x-show="!submitting"><i class="bi bi-upload"></i> Import CSV</span>
                <span x-show="submitting" x-cloak>Importing…</span>
            </button>
        </div>
    </div>
</form>
@endsection

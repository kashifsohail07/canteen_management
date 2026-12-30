@extends('layouts.app')

@section('title', 'Schools')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="Schools" sub="Uniform aur sweater ke schools" :back="route('bookshop.home')" />

<form method="POST" action="{{ route('bookshop-schools.store') }}"
      x-data="{ submitting: false }"
      @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
    @csrf
    <div class="field">
        <label for="name">School name</label>
        <input type="text" id="name" name="name" class="form-control-x @error('name') is-invalid @enderror"
               value="{{ old('name') }}" maxlength="120" required autofocus autocapitalize="words"
               placeholder="e.g. City School">
        @error('name')<div class="field-error">{{ $message }}</div>@enderror
    </div>
    <div class="save-bar">
        <button type="submit" class="btn-xl btn-save w-100" :class="{ disabled: submitting }">
            <i class="bi bi-plus-lg"></i> Add School
        </button>
    </div>
</form>

@if ($schools->isEmpty())
    <div class="act-list mt-3">
        <div class="empty">
            <i class="bi bi-building"></i>
            <div class="fw-bold text-dark">No schools yet</div>
            <div class="small text-muted">Pehle school add karein, phir sweater ya uniform stock mein school select hoga.</div>
        </div>
    </div>
@else
    <div class="list-card mt-3">
        @foreach ($schools as $school)
            <div class="list-row">
                <span class="vendor-avatar">{{ mb_strtoupper(mb_substr($school->name, 0, 1)) }}</span>
                <div class="grow">
                    <div class="name">{{ $school->name }}</div>
                </div>
                @if ($isAdmin)
                    <form method="POST" action="{{ route('bookshop-schools.destroy', $school) }}"
                          onsubmit="return confirm('{{ addslashes($school->name) }} delete karein?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-xl btn-sm-x btn-ghost" style="min-height:36px;padding:0 12px;color:var(--pay-red)" aria-label="Delete">
                            <i class="bi bi-trash"></i>
                        </button>
                    </form>
                @endif
            </div>
        @endforeach
    </div>
@endif
@endsection

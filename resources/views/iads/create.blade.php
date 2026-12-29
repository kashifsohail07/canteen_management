@extends('layouts.app')

@section('title', 'Add Student')
@section('main_class', 'has-savebar')

@section('content')
<x-page-header title="Add Student" sub="Name aur monthly fee" :back="route('iads.home')" />

<form method="POST" action="{{ route('iads.store') }}"
      x-data="{ submitting: false }"
      @submit="if (submitting) { $event.preventDefault() } else { submitting = true }">
    @csrf
    <div class="field">
        <label for="name">Student name</label>
        <input type="text" id="name" name="name" class="form-control-x" value="{{ old('name') }}" maxlength="120" required autofocus>
    </div>
    <div class="field">
        <label for="class_name">Class (optional)</label>
        <input type="text" id="class_name" name="class_name" class="form-control-x" value="{{ old('class_name') }}" maxlength="80">
    </div>
    <div class="field">
        <label for="phone">Phone (optional)</label>
        <input type="tel" id="phone" name="phone" class="form-control-x" value="{{ old('phone') }}" maxlength="30">
    </div>
    <x-money-input name="monthly_fee" label="Monthly fee" :required="false" />
    <div class="field">
        <label for="notes">Note (optional)</label>
        <textarea id="notes" name="notes" class="form-control-x" rows="2" maxlength="500">{{ old('notes') }}</textarea>
    </div>
    <div class="save-bar">
        <button type="submit" class="btn-xl btn-save w-100" :class="{ disabled: submitting }"><i class="bi bi-check2-circle"></i> Save Student</button>
    </div>
</form>
@endsection

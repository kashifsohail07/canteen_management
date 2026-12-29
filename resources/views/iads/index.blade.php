@extends('layouts.app')

@section('title', 'IADS Students')

@use('App\Support\Money')

@section('content')
<x-page-header title="Students" sub="Fees baqaya" :back="route('iads.home')">
    <a href="{{ route('iads.create') }}" class="btn-xl btn-sm-x btn-blue"><i class="bi bi-plus-lg"></i> Add</a>
</x-page-header>

<form method="GET" action="{{ route('iads.index') }}" class="search-bar">
    <i class="bi bi-search"></i>
    <input type="search" name="q" value="{{ $q }}" class="form-control-x" placeholder="Search student…" autocomplete="off">
    @if ($filter !== 'all')<input type="hidden" name="filter" value="{{ $filter }}">@endif
</form>

<div class="filter-tabs">
    <a href="{{ route('iads.index', array_filter(['q' => $q])) }}" class="{{ $filter === 'all' ? 'on' : '' }}">All</a>
    <a href="{{ route('iads.index', array_filter(['q' => $q, 'filter' => 'due'])) }}" class="{{ $filter === 'due' ? 'on' : '' }}">Fees Due</a>
</div>

@if ($students->isEmpty())
    <div class="act-list">
        <div class="empty">
            <i class="bi bi-mortarboard"></i>
            <div class="fw-bold text-dark">No students</div>
        </div>
    </div>
@else
    <div class="list-card">
        @foreach ($students as $student)
            <a href="{{ route('iads.show', $student) }}" class="list-row">
                <span class="vendor-avatar">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
                <div class="grow">
                    <div class="name">{{ $student->name }}</div>
                    <div class="meta">{{ $student->class_name ?: '—' }}</div>
                </div>
                <div class="val">{{ Money::format($student->current_balance) }}</div>
            </a>
        @endforeach
    </div>
    <div class="d-flex justify-content-center">{{ $students->links() }}</div>
@endif
@endsection

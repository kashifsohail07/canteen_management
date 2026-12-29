@extends('layouts.app')

@section('title', 'IADS')

@use('App\Support\Money')

@section('content')
<x-page-header title="IADS" sub="Students fees management" :back="route('home')" />

<section class="hero-cash">
    <div class="label"><i class="bi bi-mortarboard-fill"></i> Fees remaining</div>
    <div class="amount">{{ Money::format($remainingTotal) }}</div>
    <div class="meta">
        <span class="hero-pill">{{ $studentCount }} students</span>
        <span class="hero-pill">{{ $dueCount }} pending fees</span>
    </div>
</section>

<div class="dash-actions">
    <a href="{{ route('iads.create') }}" class="dash-action da-sale">
        <i class="bi bi-person-plus"></i>
        <span>Add Student</span>
    </a>
    <a href="{{ route('iads.index') }}" class="dash-action da-mall">
        <i class="bi bi-people"></i>
        <span>Students</span>
    </a>
    <a href="{{ route('iads.index', ['filter' => 'due']) }}" class="dash-action da-pay">
        <i class="bi bi-cash-coin"></i>
        <span>Due Fees</span>
    </a>
</div>

<div class="section-title"><span>Students</span></div>
@if ($recent->isEmpty())
    <div class="act-list">
        <div class="empty">
            <i class="bi bi-mortarboard"></i>
            <div class="fw-bold text-dark">No students yet</div>
            <a href="{{ route('iads.create') }}" class="btn-xl btn-sm-x btn-blue mt-2">Add Student</a>
        </div>
    </div>
@else
    <div class="list-card">
        @foreach ($recent as $student)
            <a href="{{ route('iads.show', $student) }}" class="list-row">
                <span class="vendor-avatar">{{ mb_strtoupper(mb_substr($student->name, 0, 1)) }}</span>
                <div class="grow">
                    <div class="name">{{ $student->name }}</div>
                    <div class="meta">{{ $student->class_name ?: 'Student' }} · Fee {{ Money::format($student->monthly_fee) }}</div>
                </div>
                <div class="val {{ bccomp((string) $student->current_balance, '0', 2) > 0 ? 'text-owed' : '' }}">
                    {{ Money::format($student->current_balance) }}
                    <div class="meta">baqaya</div>
                </div>
            </a>
        @endforeach
    </div>
@endif
@endsection

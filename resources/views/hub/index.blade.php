@extends('layouts.app')

@section('title', 'Businesses')

@section('content')
<div class="hub-hero">
    <div class="hub-kicker">Select business</div>
    <h1>Where do you want to go?</h1>
    <p>Choose a business. Each block keeps its own records.</p>
</div>

<div class="hub-grid">
    <a class="hub-card hub-canteen" href="{{ route('dashboard') }}">
        <span class="hub-icon"><i class="bi bi-wallet2"></i></span>
        <strong>Canteen</strong>
        <small>Daily accounts, sales, purchases, cash</small>
    </a>
    <a class="hub-card hub-bookshop" href="{{ route('bookshop.home') }}">
        <span class="hub-icon"><i class="bi bi-journal-bookmark-fill"></i></span>
        <strong>Bookshop</strong>
        <small>Daily sales and inventory, stock updates automatically</small>
    </a>
    <a class="hub-card hub-gift" href="{{ route('gift-lab.home') }}">
        <span class="hub-icon"><i class="bi bi-gift-fill"></i></span>
        <strong>My Gift Lab</strong>
        <small>Online orders, advance, remaining, delivery</small>
    </a>
    <a class="hub-card hub-iads" href="{{ route('iads.home') }}">
        <span class="hub-icon"><i class="bi bi-mortarboard-fill"></i></span>
        <strong>IADS</strong>
        <small>Student fee management</small>
    </a>
</div>
@endsection

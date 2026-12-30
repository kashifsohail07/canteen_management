<!doctype html>
<html lang="en">
<head>
    @include('layouts.partials.head')
    <link rel="stylesheet" href="{{ asset('business-hub.css') }}?v={{ filemtime(public_path('business-hub.css')) }}">
    @if (request()->routeIs('bookshop*', 'gift-lab.*', 'iads.*', 'home'))
        <link rel="stylesheet" href="{{ asset('bookshop-inventory.css') }}">
    @endif
    @stack('head')
</head>
<body class="app-body is-page-loading"
      x-data="pageShell()"
      x-init="ready()"
      @pageshow.window="onPageShow($event)"
      @keydown.escape.window="moreOpen = false">
@php
    $user = auth()->user();
    $topDate = ($topDate ?? null) ?: now();
    $is = fn (...$patterns) => request()->routeIs(...$patterns);
    $biz = 'canteen';
    if ($is('home', 'profile.*', 'users.*')) {
        $biz = 'hub';
    } elseif ($is('bookshop.*', 'bookshop-inventory.*', 'bookshop-schools.*')) {
        $biz = 'bookshop';
    } elseif ($is('gift-lab.*')) {
        $biz = 'giftlab';
    } elseif ($is('iads.*')) {
        $biz = 'iads';
    }

    // Keep Sale / Bill / Pay / Home on the same business day the user is viewing.
    $navDate = $entryDate ?? request()->query('date');
    if ((! is_string($navDate) || $navDate === '')
        && $topDate instanceof \Illuminate\Support\Carbon
        && ! $topDate->isToday()
        && request()->routeIs(
            'dashboard', 'dashboard.activity', 'sales.*', 'purchases.*', 'payments.*',
            'closing.*', 'expenses.*', 'rent.*', 'owner.*', 'customers.payment', 'customers.udhaar', 'activity.*'
        )) {
        $navDate = $topDate->toDateString();
    }
    if (is_string($navDate) && $navDate === now()->toDateString()) {
        $navDate = null;
    }
    $navQ = is_string($navDate) && $navDate !== '' ? ['date' => $navDate] : [];

    $brand = match ($biz) {
        'hub' => ['route' => route('home'), 'icon' => 'bi-grid-fill', 'label' => 'Business Hisab'],
        'bookshop' => ['route' => route('bookshop.home'), 'icon' => 'bi-journal-bookmark-fill', 'label' => 'Bookshop'],
        'giftlab' => ['route' => route('gift-lab.home'), 'icon' => 'bi-gift-fill', 'label' => 'My Gift Lab'],
        'iads' => ['route' => route('iads.home'), 'icon' => 'bi-mortarboard-fill', 'label' => 'IADS'],
        default => ['route' => route('dashboard', $navQ), 'icon' => 'bi-wallet2', 'label' => 'Canteen Hisab'],
    };
    $giftTodayAlerts = $giftTodayAlerts ?? collect();
    $showGiftNotify = $biz === 'giftlab';
@endphp

<div class="app-shell">
    <div class="page-loader" aria-live="polite" :aria-busy="pageBusy.toString()">
        <div class="page-loader-card">
            <span class="spinner-dot page-loader-spin"></span>
            <span>Loading…</span>
        </div>
    </div>

    <header class="topbar">
        <a class="brand" href="{{ $brand['route'] }}">
            <span class="brand-logo"><i class="bi {{ $brand['icon'] }}"></i></span>
            <span>{{ $brand['label'] }}</span>
        </a>
        <div class="topbar-actions">
            @if ($showGiftNotify)
                <div class="notify-wrap" x-data="{ notifyOpen: false }" @keydown.escape.window="notifyOpen = false">
                    <button type="button" class="topbar-icon-btn" @click="notifyOpen = !notifyOpen" aria-label="Gift Lab notifications" title="Notifications">
                        <i class="bi {{ $giftTodayAlerts->isNotEmpty() ? 'bi-bell-fill' : 'bi-bell' }}"></i>
                        @if ($giftTodayAlerts->isNotEmpty())
                            <span class="notify-badge">{{ $giftTodayAlerts->count() }}</span>
                        @endif
                    </button>
                    <div class="notify-panel" x-cloak x-show="notifyOpen" @click.outside="notifyOpen = false">
                        <strong>Aaj ki deliveries</strong>
                        @forelse ($giftTodayAlerts as $alert)
                            <a href="{{ route('gift-lab.show', $alert) }}" class="notify-item">
                                <span>
                                    <b>{{ $alert->customer_name }}</b>
                                    <small>{{ $alert->deliveryLabel() }} · {{ $alert->details ?: 'Order' }}</small>
                                </span>
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        @empty
                            <p class="notify-empty">Aaj koi delivery nahi.</p>
                        @endforelse
                    </div>
                </div>
            @endif
            <a class="topbar-icon-btn" href="{{ route('home') }}" aria-label="All businesses" title="All businesses">
                <i class="bi bi-grid"></i>
            </a>
            <button type="button" class="topbar-icon-btn" @click="refresh()" :disabled="pageBusy" aria-label="Refresh page" title="Refresh">
                <i class="bi bi-arrow-clockwise"></i>
            </button>
            <span class="date-chip"><i class="bi bi-calendar3"></i> {{ $topDate->format('D, d M') }}</span>
        </div>
    </header>

    <main class="app-main @yield('main_class')">
        @if (session('success'))
            <div class="flash flash-success" role="status"><i class="bi bi-check-circle-fill"></i><div>{{ session('success') }}</div></div>
        @endif
        @if (session('error'))
            <div class="flash flash-error" role="alert"><i class="bi bi-exclamation-triangle-fill"></i><div>{{ session('error') }}</div></div>
        @endif
        @if ($errors->any())
            <div class="flash flash-error" role="alert">
                <i class="bi bi-exclamation-octagon-fill"></i>
                <div>
                    @if ($errors->count() === 1)
                        {{ $errors->first() }}
                    @else
                        <ul>@foreach (array_unique($errors->all()) as $message)<li>{{ $message }}</li>@endforeach</ul>
                    @endif
                </div>
            </div>
        @endif

        @yield('content')
    </main>

    @if ($biz === 'canteen')
        <nav class="bottom-nav" aria-label="Canteen">
            <a href="{{ route('dashboard', $navQ) }}" class="nav-item {{ $is('dashboard') ? 'active' : '' }}">
                <i class="bi {{ $is('dashboard') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('sales.create', $navQ) }}" class="nav-item {{ $is('sales.*') ? 'active' : '' }}">
                <i class="bi {{ $is('sales.*') ? 'bi-cash-stack' : 'bi-cash' }}"></i>
                <span>Sale</span>
            </a>
            <a href="{{ route('purchases.create', $navQ) }}" class="nav-item nav-primary {{ $is('purchases.*') ? 'active' : '' }}">
                <span class="nav-fab"><i class="bi bi-plus-lg"></i></span>
                <span>Bill</span>
            </a>
            <a href="{{ route('payments.create', $navQ) }}" class="nav-item {{ $is('payments.*') ? 'active' : '' }}">
                <i class="bi {{ $is('payments.*') ? 'bi-send-fill' : 'bi-send' }}"></i>
                <span>Pay</span>
            </a>
            <button type="button" class="nav-item {{ $is('vendors.*', 'customers.*', 'required-items.*', 'rent.*', 'closing.*', 'reports.*', 'settings.*', 'setup.*', 'segments.*', 'owner.*', 'users.*', 'profile.*') ? 'active' : '' }}" @click="moreOpen = true" aria-haspopup="dialog">
                <i class="bi {{ $is('vendors.*', 'customers.*', 'required-items.*', 'rent.*', 'closing.*', 'reports.*', 'settings.*', 'setup.*', 'segments.*', 'owner.*', 'users.*', 'profile.*') ? 'bi-grid-fill' : 'bi-grid' }}"></i>
                <span>More</span>
            </button>
        </nav>
    @elseif ($biz === 'bookshop')
        <nav class="bottom-nav" aria-label="Bookshop">
            <a href="{{ route('bookshop.home') }}" class="nav-item {{ $is('bookshop.home') ? 'active' : '' }}">
                <i class="bi {{ $is('bookshop.home') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('bookshop.sales.create') }}" class="nav-item {{ $is('bookshop.sales.*') ? 'active' : '' }}">
                <i class="bi {{ $is('bookshop.sales.*') ? 'bi-cash-stack' : 'bi-cash' }}"></i>
                <span>Sale</span>
            </a>
            <a href="{{ route('bookshop-inventory.create') }}" class="nav-item nav-primary {{ $is('bookshop-inventory.create') ? 'active' : '' }}">
                <span class="nav-fab"><i class="bi bi-plus-lg"></i></span>
                <span>Stock</span>
            </a>
            <a href="{{ route('bookshop-inventory.index') }}" class="nav-item {{ $is('bookshop-inventory.index', 'bookshop-inventory.show', 'bookshop-inventory.edit') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i>
                <span>Inventory</span>
            </a>
            <button type="button" class="nav-item {{ $is('bookshop-schools.*', 'profile.*', 'users.*') ? 'active' : '' }}" @click="moreOpen = true" aria-haspopup="dialog">
                <i class="bi {{ $is('bookshop-schools.*', 'profile.*', 'users.*') ? 'bi-grid-fill' : 'bi-grid' }}"></i>
                <span>More</span>
            </button>
        </nav>
    @elseif ($biz === 'giftlab')
        <nav class="bottom-nav" aria-label="Gift Lab">
            <a href="{{ route('gift-lab.home') }}" class="nav-item {{ $is('gift-lab.home') ? 'active' : '' }}">
                <i class="bi {{ $is('gift-lab.home') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('gift-lab.index') }}" class="nav-item {{ $is('gift-lab.index', 'gift-lab.show') ? 'active' : '' }}">
                <i class="bi bi-bag-check"></i>
                <span>Orders</span>
            </a>
            <a href="{{ route('gift-lab.create') }}" class="nav-item nav-primary {{ $is('gift-lab.create') ? 'active' : '' }}">
                <span class="nav-fab"><i class="bi bi-plus-lg"></i></span>
                <span>Order</span>
            </a>
            <a href="{{ route('gift-lab.index', ['filter' => 'delivery']) }}" class="nav-item {{ request('filter') === 'delivery' ? 'active' : '' }}">
                <i class="bi bi-truck"></i>
                <span>Delivery</span>
            </a>
            <button type="button" class="nav-item" @click="moreOpen = true" aria-haspopup="dialog">
                <i class="bi bi-grid"></i>
                <span>More</span>
            </button>
        </nav>
    @elseif ($biz === 'iads')
        <nav class="bottom-nav" aria-label="IADS">
            <a href="{{ route('iads.home') }}" class="nav-item {{ $is('iads.home') ? 'active' : '' }}">
                <i class="bi {{ $is('iads.home') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('iads.index') }}" class="nav-item {{ $is('iads.index', 'iads.show') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>Students</span>
            </a>
            <a href="{{ route('iads.create') }}" class="nav-item nav-primary {{ $is('iads.create') ? 'active' : '' }}">
                <span class="nav-fab"><i class="bi bi-plus-lg"></i></span>
                <span>Student</span>
            </a>
            <a href="{{ route('iads.index', ['filter' => 'due']) }}" class="nav-item {{ request('filter') === 'due' ? 'active' : '' }}">
                <i class="bi bi-cash-coin"></i>
                <span>Fees</span>
            </a>
            <button type="button" class="nav-item" @click="moreOpen = true" aria-haspopup="dialog">
                <i class="bi bi-grid"></i>
                <span>More</span>
            </button>
        </nav>
    @else
        <nav class="bottom-nav" aria-label="Hub">
            <a href="{{ route('home') }}" class="nav-item {{ $is('home') ? 'active' : '' }}">
                <i class="bi {{ $is('home') ? 'bi-house-door-fill' : 'bi-house-door' }}"></i>
                <span>Home</span>
            </a>
            <a href="{{ route('dashboard') }}" class="nav-item">
                <i class="bi bi-wallet2"></i>
                <span>Canteen</span>
            </a>
            <a href="{{ route('bookshop.home') }}" class="nav-item nav-primary">
                <span class="nav-fab"><i class="bi bi-grid-fill"></i></span>
                <span>Shop</span>
            </a>
            <a href="{{ route('profile.edit') }}" class="nav-item {{ $is('profile.*') ? 'active' : '' }}">
                <i class="bi bi-person"></i>
                <span>Profile</span>
            </a>
            <button type="button" class="nav-item" @click="moreOpen = true" aria-haspopup="dialog">
                <i class="bi bi-grid"></i>
                <span>More</span>
            </button>
        </nav>
    @endif
</div>

{{-- "More" bottom sheet --}}
<div x-cloak x-show="moreOpen" class="sheet-backdrop" @click="moreOpen = false"
     x-transition:enter="fade-enter" x-transition:enter-start="fade-start" x-transition:enter-end="fade-end"
     x-transition:leave="fade-enter" x-transition:leave-start="fade-end" x-transition:leave-end="fade-start"></div>
<div x-cloak x-show="moreOpen" class="sheet" role="dialog" aria-label="Menu"
     x-transition:enter="sheet-enter" x-transition:enter-start="sheet-enter-start" x-transition:enter-end="sheet-enter-end"
     x-transition:leave="sheet-enter" x-transition:leave-start="sheet-enter-end" x-transition:leave-end="sheet-enter-start">
    <div class="grabber"></div>
    <h3>Menu <small class="text-muted fw-normal fs-6">· {{ $user->name }} ({{ $user->role->label() }})</small></h3>
    <div class="sheet-grid">
        <a class="sheet-link" href="{{ route('home') }}"><i class="bi bi-grid-fill"></i>All Businesses</a>
        <a class="sheet-link" href="{{ route('profile.edit') }}"><i class="bi bi-person-circle"></i>My Profile</a>
        @if ($biz === 'canteen')
            <a class="sheet-link" href="{{ route('vendors.index') }}"><i class="bi bi-people-fill"></i>Vendors</a>
            <a class="sheet-link" href="{{ route('customers.index') }}"><i class="bi bi-person-badge"></i>Customers</a>
            <a class="sheet-link" href="{{ route('required-items.index') }}"><i class="bi bi-bag-plus-fill"></i>Required Items</a>
            <a class="sheet-link" href="{{ route('owner.index') }}"><i class="bi bi-person-badge-fill"></i>Owner / Pocket</a>
            <a class="sheet-link" href="{{ route('reports.rent-side') }}"><i class="bi bi-calendar3"></i>Rent Side History</a>
            <a class="sheet-link" href="{{ route('rent.pay', $navQ) }}"><i class="bi bi-house-lock-fill"></i>Rent Pay</a>
            <a class="sheet-link" href="{{ route('closing.show', $navQ) }}"><i class="bi bi-lock-fill"></i>Din Close</a>
            <a class="sheet-link" href="{{ route('reports.index') }}"><i class="bi bi-file-earmark-bar-graph-fill"></i>Reports</a>
            @if ($user->isAdmin())
                <a class="sheet-link" href="{{ route('segments.index') }}"><i class="bi bi-ui-checks-grid"></i>Segments</a>
                <a class="sheet-link" href="{{ route('settings.edit') }}"><i class="bi bi-gear-fill"></i>Settings</a>
            @endif
        @elseif ($biz === 'bookshop')
            <a class="sheet-link" href="{{ route('bookshop.sales.create') }}"><i class="bi bi-cash-coin"></i>Add Sale</a>
            <a class="sheet-link" href="{{ route('bookshop-inventory.index') }}"><i class="bi bi-box-seam-fill"></i>Inventory</a>
            <a class="sheet-link" href="{{ route('bookshop-schools.index') }}"><i class="bi bi-building"></i>Schools</a>
        @elseif ($biz === 'giftlab')
            <a class="sheet-link" href="{{ route('gift-lab.create') }}"><i class="bi bi-plus-lg"></i>New Order</a>
            <a class="sheet-link" href="{{ route('gift-lab.index') }}"><i class="bi bi-bag-check"></i>All Orders</a>
        @elseif ($biz === 'iads')
            <a class="sheet-link" href="{{ route('iads.create') }}"><i class="bi bi-person-plus"></i>Add Student</a>
            <a class="sheet-link" href="{{ route('iads.index') }}"><i class="bi bi-people"></i>All Students</a>
        @endif
        @if ($user->isSuperUser())
            <a class="sheet-link" href="{{ route('users.index') }}"><i class="bi bi-people-fill"></i>Users</a>
        @endif
        <form method="POST" action="{{ route('logout') }}" class="m-0">
            @csrf
            <button type="submit" class="sheet-link danger"><i class="bi bi-box-arrow-right"></i>Logout</button>
        </form>
    </div>
</div>

@stack('scripts')
</body>
</html>

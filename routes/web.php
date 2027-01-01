<?php

use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BookshopHomeController;
use App\Http\Controllers\BookshopInventoryController;
use App\Http\Controllers\BookshopSaleController;
use App\Http\Controllers\BookshopSchoolController;
use App\Http\Controllers\ClosingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerSearchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\GiftLabController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\IadsController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\OwnerController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\RentController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RequiredItemController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleSegmentController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VendorController;
use App\Http\Controllers\VendorSearchController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Guest
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');
});

/*
|--------------------------------------------------------------------------
| Authenticated (admin and staff)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Profile (any active user)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Business hub
    Route::get('/', [HubController::class, 'index'])->name('home');

    // Canteen dashboard + activity feed
    Route::get('/canteen', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/activity', [DashboardController::class, 'activity'])->name('dashboard.activity');
    Route::get('/dashboard/activity/{activityLog}', [DashboardController::class, 'showActivity'])->name('dashboard.activity.show');
    Route::get('/activity/{activityLog}', [ActivityController::class, 'show'])->name('activity.show');

    // Vendors + autocomplete API
    Route::get('/api/vendors/search', VendorSearchController::class)->name('vendors.search');
    Route::resource('vendors', VendorController::class)->except(['destroy']); // destroy = admin only below

    // Customers (udhaar ledger) + autocomplete
    Route::get('/api/customers/search', CustomerSearchController::class)->name('customers.search');
    Route::resource('customers', CustomerController::class)->except(['destroy']);

    // Bookshop: daily sale + inventory
    Route::get('/bookshop', [BookshopHomeController::class, 'index'])->name('bookshop.home');
    Route::get('/bookshop/sales/create', [BookshopSaleController::class, 'create'])->name('bookshop.sales.create');
    Route::post('/bookshop/sales', [BookshopSaleController::class, 'store'])->name('bookshop.sales.store');
    Route::get('/bookshop/sales/{bookshopSale}', [BookshopSaleController::class, 'show'])->name('bookshop.sales.show');
    Route::get('/bookshop-inventory/{bookshopItem}/image', [BookshopInventoryController::class, 'image'])->name('bookshop-inventory.image');
    Route::get('/api/bookshop/sweater-stock', [BookshopInventoryController::class, 'sweaterStock'])->name('bookshop-inventory.sweater-stock');
    Route::get('/api/bookshop/item-stock', [BookshopInventoryController::class, 'itemStock'])->name('bookshop-inventory.item-stock');
    Route::get('/bookshop-inventory/sample.csv', [BookshopInventoryController::class, 'sample'])->name('bookshop-inventory.sample');
    Route::get('/bookshop-inventory/import', [BookshopInventoryController::class, 'importForm'])->name('bookshop-inventory.import');
    Route::post('/bookshop-inventory/import', [BookshopInventoryController::class, 'import'])->name('bookshop-inventory.import.store');
    Route::get('/bookshop-inventory/report.pdf', [BookshopInventoryController::class, 'report'])->name('bookshop-inventory.report');
    Route::resource('bookshop-inventory', BookshopInventoryController::class)
        ->parameters(['bookshop-inventory' => 'bookshopItem'])
        ->except(['destroy']);
    Route::get('/bookshop-schools', [BookshopSchoolController::class, 'index'])->name('bookshop-schools.index');
    Route::post('/bookshop-schools', [BookshopSchoolController::class, 'store'])->name('bookshop-schools.store');

    // My Gift Lab orders
    Route::get('/gift-lab', [GiftLabController::class, 'home'])->name('gift-lab.home');
    Route::get('/gift-lab/orders', [GiftLabController::class, 'index'])->name('gift-lab.index');
    Route::get('/gift-lab/orders/create', [GiftLabController::class, 'create'])->name('gift-lab.create');
    Route::post('/gift-lab/orders', [GiftLabController::class, 'store'])->name('gift-lab.store');
    Route::get('/gift-lab/orders/{giftLabOrder}/image', [GiftLabController::class, 'image'])->name('gift-lab.image');
    Route::get('/gift-lab/orders/{giftLabOrder}', [GiftLabController::class, 'show'])->name('gift-lab.show');
    Route::post('/gift-lab/orders/{giftLabOrder}/pay', [GiftLabController::class, 'pay'])->name('gift-lab.pay');
    Route::post('/gift-lab/orders/{giftLabOrder}/deliver', [GiftLabController::class, 'deliver'])->name('gift-lab.deliver');

    // IADS student fees
    Route::get('/iads', [IadsController::class, 'home'])->name('iads.home');
    Route::get('/iads/students', [IadsController::class, 'index'])->name('iads.index');
    Route::get('/iads/students/create', [IadsController::class, 'create'])->name('iads.create');
    Route::post('/iads/students', [IadsController::class, 'store'])->name('iads.store');
    Route::get('/iads/students/{iadsStudent}', [IadsController::class, 'show'])->name('iads.show');
    Route::post('/iads/students/{iadsStudent}/charge', [IadsController::class, 'charge'])->name('iads.charge');
    Route::post('/iads/students/{iadsStudent}/pay', [IadsController::class, 'pay'])->name('iads.pay');
    Route::get('/customers-udhaar/create', [CustomerController::class, 'udhaarForm'])->name('customers.udhaar');
    Route::post('/customers-udhaar', [CustomerController::class, 'storeUdhaar'])->name('customers.udhaar.store');
    Route::get('/customers-payment/create', [CustomerController::class, 'paymentForm'])->name('customers.payment');
    Route::post('/customers-payment', [CustomerController::class, 'storePayment'])->name('customers.payment.store');

    // Quick entry
    Route::get('/sales/create', [SaleController::class, 'create'])->name('sales.create');
    Route::post('/sales', [SaleController::class, 'store'])->name('sales.store');

    Route::get('/purchases/create', [PurchaseController::class, 'create'])->name('purchases.create');
    Route::get('/api/purchases/today-deliveries', [PurchaseController::class, 'todayDeliveries'])->name('purchases.today-deliveries');
    Route::post('/purchases', [PurchaseController::class, 'store'])->name('purchases.store');

    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');

    Route::get('/expenses/create', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');

    // Rent
    Route::get('/rent/create', [RentController::class, 'create'])->name('rent.create');
    Route::post('/rent/reserve', [RentController::class, 'storeReserve'])->name('rent.reserve');
    Route::post('/rent/skip', [RentController::class, 'skip'])->name('rent.skip');
    Route::get('/rent/pay', [RentController::class, 'payForm'])->name('rent.pay');
    Route::post('/rent/pay', [RentController::class, 'storePay'])->name('rent.pay.store');

    // Owner
    Route::get('/owner', [OwnerController::class, 'index'])->name('owner.index');
    Route::get('/owner/deposit', [OwnerController::class, 'deposit'])->name('owner.deposit');
    Route::post('/owner/deposit', [OwnerController::class, 'storeDeposit'])->name('owner.deposit.store');
    Route::get('/owner/repayment', [OwnerController::class, 'repayment'])->name('owner.repayment');
    Route::post('/owner/repayment', [OwnerController::class, 'storeRepayment'])->name('owner.repayment.store');

    // Day closing (closing itself is admin-only via policy)
    Route::get('/closing', [ClosingController::class, 'show'])->name('closing.show');
    Route::post('/closing', [ClosingController::class, 'close'])->name('closing.close');

    // Required items (market shopping list)
    Route::get('/required-items', [RequiredItemController::class, 'index'])->name('required-items.index');
    Route::get('/required-items/create', [RequiredItemController::class, 'create'])->name('required-items.create');
    Route::post('/required-items', [RequiredItemController::class, 'store'])->name('required-items.store');
    Route::get('/required-items/{requiredItem}/fulfill', [RequiredItemController::class, 'fulfillForm'])->name('required-items.fulfill');
    Route::post('/required-items/{requiredItem}/fulfill', [RequiredItemController::class, 'fulfill'])->name('required-items.fulfill.store');
    Route::delete('/required-items/{requiredItem}', [RequiredItemController::class, 'destroy'])->name('required-items.destroy');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/daily', [ReportController::class, 'daily'])->name('reports.daily');
    Route::get('/reports/daily-mini', [ReportController::class, 'dailyMini'])->name('reports.daily-mini');
    Route::get('/reports/vendors', [ReportController::class, 'vendors'])->name('reports.vendors');
    Route::get('/reports/vendor/{vendor}', [ReportController::class, 'vendor'])->name('reports.vendor');
    Route::get('/reports/monthly', [ReportController::class, 'monthly'])->name('reports.monthly');
    Route::get('/reports/monthly-summary', [ReportController::class, 'monthlySummary'])->name('reports.monthly-summary');
    Route::get('/reports/rent-side', [ReportController::class, 'rentSide'])->name('reports.rent-side');

    // Private bill photos
    Route::get('/invoices/{purchase}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::post('/invoices/{purchase}/replace', [InvoiceController::class, 'replace'])->name('invoices.replace');
});

/*
|--------------------------------------------------------------------------
| Admin only
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'admin'])->group(function () {
    Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('/segments', [SaleSegmentController::class, 'index'])->name('segments.index');
    Route::post('/segments', [SaleSegmentController::class, 'store'])->name('segments.store');
    Route::put('/segments/{segment}', [SaleSegmentController::class, 'update'])->name('segments.update');
    Route::post('/segments/{segment}/move', [SaleSegmentController::class, 'move'])->name('segments.move');
    Route::delete('/segments/{segment}', [SaleSegmentController::class, 'destroy'])->name('segments.destroy');

    Route::post('/closing/reopen', [ClosingController::class, 'reopen'])->name('closing.reopen');

    Route::post('/vendors/{vendor}/adjust-balance', [VendorController::class, 'adjustBalance'])->name('vendors.adjust-balance');
    Route::post('/vendors/{vendor}/opening-balance', [VendorController::class, 'setOpeningBalance'])->name('vendors.opening-balance');
    Route::delete('/vendors/{vendor}', [VendorController::class, 'destroy'])->name('vendors.destroy');

    Route::post('/customers/{customer}/adjust-balance', [CustomerController::class, 'adjustBalance'])->name('customers.adjust-balance');
    Route::post('/customers/{customer}/opening-balance', [CustomerController::class, 'setOpeningBalance'])->name('customers.opening-balance');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');

    Route::delete('/bookshop-inventory/{bookshopItem}', [BookshopInventoryController::class, 'destroy'])->name('bookshop-inventory.destroy');
    Route::delete('/bookshop-schools/{bookshopSchool}', [BookshopSchoolController::class, 'destroy'])->name('bookshop-schools.destroy');

    Route::get('/setup/vendors', [SetupController::class, 'vendors'])->name('setup.vendors');
    Route::post('/setup/vendors', [SetupController::class, 'storeVendors'])->name('setup.vendors.store');
});

/*
|--------------------------------------------------------------------------
| Super User only — user management + edit posted sales
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active', 'super_user'])->group(function () {
    Route::put('/sales/{sale}', [SaleController::class, 'update'])->name('sales.update');
    Route::delete('/sales/{sale}', [SaleController::class, 'destroy'])->name('sales.destroy');
    Route::delete('/purchases/{purchase}', [PurchaseController::class, 'destroy'])->name('purchases.destroy');
    Route::delete('/payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle-active');
});

<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Auth\AccountController;
use App\Http\Controllers\Auth\ActivateController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\Owner\BillingController;
use App\Http\Controllers\Owner\DashboardController;
use App\Http\Controllers\Owner\MeterController;
use App\Http\Controllers\Owner\OccupancyController;
use App\Http\Controllers\Owner\OwnerTicketController;
use App\Http\Controllers\Owner\PropertyController;
use App\Http\Controllers\Owner\RoomController;
use App\Http\Controllers\Owner\VerifyController;
use App\Http\Controllers\Tenant\HomeController as TenantHomeController;
use App\Http\Controllers\Tenant\PaymentController as TenantPaymentController;
use App\Http\Controllers\Tenant\TenantTicketController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    $user = $request->user();

    return redirect($user ? $user->homePath() : route('login'));
});

/* ---------------- Autentikasi ---------------- */
Route::get('/masuk', [LoginController::class, 'show'])->name('login');
Route::post('/masuk', [LoginController::class, 'store'])->name('login.store');
Route::post('/keluar', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::get('/daftar', [RegisterController::class, 'show'])->name('register');
Route::post('/daftar', [RegisterController::class, 'store'])->name('register.store');

Route::get('/aktivasi', [ActivateController::class, 'show'])->name('activate');
Route::post('/aktivasi', [ActivateController::class, 'store'])->name('activate.store');

/* ---------------- Demo ---------------- */
Route::prefix('demo')->name('demo.')->group(function () {
    Route::post('/shift', [DemoController::class, 'shift'])->name('shift');
    Route::post('/switch', [DemoController::class, 'switchAccount'])->name('switch');
    Route::post('/reset', [DemoController::class, 'reset'])->name('reset');
});

/* ---------------- Akun & Media Privat ---------------- */
Route::middleware('auth')->group(function () {
    Route::put('/akun/profil', [AccountController::class, 'updateProfile'])->name('account.profile');
    Route::put('/akun/sandi', [AccountController::class, 'updatePassword'])->name('account.password');

    Route::get('/media/ktp/{tenant}', [MediaController::class, 'ktp'])->name('media.ktp');
    Route::get('/media/proof/{payment}', [MediaController::class, 'proof'])->name('media.proof');
    Route::get('/media/ticket/{ticket}/{index}', [MediaController::class, 'ticketPhoto'])->name('media.ticket');
});

/* ---------------- Pemilik (/p) ---------------- */
Route::prefix('p')->name('owner.')->middleware(['auth', 'role:owner'])->group(function () {
    Route::get('/', [DashboardController::class, 'home'])->name('home');
    Route::post('/properti-aktif', [DashboardController::class, 'switchProperty'])->name('switch-property');
    Route::get('/lainnya', [DashboardController::class, 'more'])->name('more');
    Route::get('/laporan', [DashboardController::class, 'reports'])->name('reports');
    Route::get('/kas', [DashboardController::class, 'cashBook'])->name('cash-book');
    Route::get('/langganan', [DashboardController::class, 'subscription'])->name('subscription');
    Route::get('/akun', [DashboardController::class, 'account'])->name('account');

    // Properti
    Route::get('/properti', [PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properti/baru', [PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properti', [PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properti/{property}', [PropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/properti/{property}', [PropertyController::class, 'update'])->name('properties.update');
    Route::delete('/properti/{property}', [PropertyController::class, 'destroy'])->name('properties.destroy');

    // Kamar & Hunian
    Route::get('/kamar', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/kamar/baru', [RoomController::class, 'create'])->name('rooms.create');
    Route::post('/kamar', [RoomController::class, 'store'])->name('rooms.store');
    Route::get('/kamar/{room}', [RoomController::class, 'show'])->name('rooms.show');
    Route::get('/kamar/{room}/ubah', [RoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/kamar/{room}', [RoomController::class, 'update'])->name('rooms.update');
    Route::delete('/kamar/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
    Route::post('/kamar/{room}/perbaikan', [RoomController::class, 'maintenance'])->name('rooms.maintenance');

    Route::get('/kamar/{room}/check-in', [OccupancyController::class, 'checkInForm'])->name('rooms.checkin');
    Route::post('/kamar/{room}/check-in', [OccupancyController::class, 'checkInStore'])->name('rooms.checkin.store');
    Route::get('/kamar/{room}/check-out', [OccupancyController::class, 'checkOutForm'])->name('rooms.checkout');
    Route::post('/kamar/{room}/check-out', [OccupancyController::class, 'checkOutStore'])->name('rooms.checkout.store');
    Route::post('/kontrak/{contract}/perpanjang', [OccupancyController::class, 'extend'])->name('contracts.extend');

    // Meter & Tagihan
    Route::get('/meter', [MeterController::class, 'index'])->name('meter.index');
    Route::post('/meter', [MeterController::class, 'store'])->name('meter.store');

    Route::get('/tagihan', [BillingController::class, 'index'])->name('bills.index');
    Route::get('/tagihan/{invoice}', [BillingController::class, 'show'])->name('bills.show');
    Route::get('/tagihan/{invoice}/kuitansi.pdf', [BillingController::class, 'receiptPdf'])->name('bills.pdf');
    Route::post('/tagihan/{invoice}/tunai', [VerifyController::class, 'recordCash'])->name('bills.cash');

    // Verifikasi
    Route::get('/verifikasi', [VerifyController::class, 'index'])->name('verify.index');
    Route::post('/verifikasi/{payment}/setuju', [VerifyController::class, 'approve'])->name('verify.approve');
    Route::post('/verifikasi/{payment}/tolak', [VerifyController::class, 'reject'])->name('verify.reject');
    Route::post('/verifikasi/{payment}/batal', [VerifyController::class, 'undo'])->name('verify.undo');

    // Keluhan
    Route::get('/keluhan', [OwnerTicketController::class, 'index'])->name('tickets.index');
    Route::get('/keluhan/{ticket}', [OwnerTicketController::class, 'show'])->name('tickets.show');
    Route::post('/keluhan/{ticket}', [OwnerTicketController::class, 'update'])->name('tickets.update');
});

/* ---------------- Penghuni (/h) ---------------- */
Route::prefix('h')->name('tenant.')->middleware(['auth', 'role:tenant'])->group(function () {
    Route::get('/', [TenantHomeController::class, 'home'])->name('home');
    Route::get('/riwayat', [TenantHomeController::class, 'history'])->name('history');
    Route::get('/akun', [TenantHomeController::class, 'account'])->name('account');
    Route::post('/selesai', [TenantHomeController::class, 'requestEnd'])->name('end.request');
    Route::post('/selesai/batal', [TenantHomeController::class, 'cancelEnd'])->name('end.cancel');

    Route::get('/tagihan/{invoice}', [TenantPaymentController::class, 'show'])->name('invoices.show');
    Route::get('/tagihan/{invoice}/bayar', [TenantPaymentController::class, 'create'])->name('invoices.pay');
    Route::post('/tagihan/{invoice}/bayar', [TenantPaymentController::class, 'store'])->name('invoices.pay.store');
    Route::get('/tagihan/{invoice}/kuitansi.pdf', [BillingController::class, 'receiptPdf'])->name('invoices.pdf');

    Route::get('/keluhan', [TenantTicketController::class, 'index'])->name('tickets.index');
    Route::get('/keluhan/baru', [TenantTicketController::class, 'create'])->name('tickets.create');
    Route::post('/keluhan', [TenantTicketController::class, 'store'])->name('tickets.store');
    Route::get('/keluhan/{ticket}', [TenantTicketController::class, 'show'])->name('tickets.show');
    Route::post('/keluhan/{ticket}', [TenantTicketController::class, 'update'])->name('tickets.update');
});

/* ---------------- Admin (/admin) ---------------- */
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    Route::get('/', [AdminController::class, 'home'])->name('home');
    Route::get('/pemilik', [AdminController::class, 'owners'])->name('owners.index');
    Route::post('/pemilik', [AdminController::class, 'storeOwner'])->name('owners.store');
    Route::get('/pemilik/{owner}', [AdminController::class, 'showOwner'])->name('owners.show');
    Route::post('/pemilik/{owner}/aktif', [AdminController::class, 'toggleOwner'])->name('owners.toggle');
    Route::post('/pemilik/{owner}/tagihan', [AdminController::class, 'updateOwnerBilling'])->name('owners.billing');
    Route::get('/paket', [AdminController::class, 'plans'])->name('plans.index');
    Route::put('/paket/{plan}', [AdminController::class, 'updatePlan'])->name('plans.update');
    Route::get('/akun', [AdminController::class, 'account'])->name('account');
});

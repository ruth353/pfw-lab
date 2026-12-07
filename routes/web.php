<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MatakuliahController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PublisherController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\QuestionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    return redirect()->route('dashboard.index');
});

// ROUTE LOGIN (Guest only)
Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('auth.login');

// ROUTE LOGOUT
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('auth.logout');

// Guest routes (tidak perlu login)
Route::get('/home', [HomeController::class, 'index']);

Route::get('/mahasiswa/detail', [MahasiswaController::class, 'detail']);
Route::get('/mahasiswa/profile', [MahasiswaController::class, 'profile']);

Route::post('question/store', [QuestionController::class, 'store'])
		->name('question.store');

Route::get('question', [QuestionController::class, 'index'])
		->name('question.index');

// Guest CRUD for categories (Eloquent), products (Query Builder), publishers (Eloquent), and books (Query Builder)
Route::prefix('guest')->name('guest.')->group(function () {
    Route::get('/', function () {
        $publishers = \App\Models\Publisher::withCount('books')->get();
        $books = \Illuminate\Support\Facades\DB::table('books')
            ->join('publishers', 'books.publisher_id', '=', 'publishers.id')
            ->select('books.*', 'publishers.name as publisher_name')
            ->get();
        return view('guest.home', compact('publishers', 'books'));
    })->name('home');
    Route::resource('publishers', PublisherController::class);
    Route::resource('books', BookController::class);
    Route::resource('categories', CategoryController::class);
    Route::resource('products', ProductController::class);
});

// Route yang memerlukan login
Route::middleware(['auth'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->name('dashboard.index');

    Route::get('/admin', [DashboardController::class, 'index'])->name('admin.index');
    Route::redirect('/admin/dashboard', '/dashboard')->name('dashboard');
    Route::redirect('/admin/pelanggan', '/pelanggan');
    Route::redirect('/admin/users', '/users');

    // Hanya Super Admin yang dapat mengelola data user
    Route::middleware(['checkrole:Super Admin'])->group(function () {
        Route::resource('users', UserController::class);
    });

    // Super Admin dan Mitra dapat mengakses data pelanggan
    Route::middleware(['checkrole:Super Admin,Mitra'])->group(function () {
        Route::resource('pelanggan', PelangganController::class);
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::middleware(['checkrole:Super Admin'])->group(function () {
            Route::resource('users', UserController::class);
        });
    });
});

Route::get('/auth/redirect-google',
    [AuthController::class, 'redirectToGoogle']
)->name('redirect.google');

Route::get('/google/callback',
    [AuthController::class, 'handleGoogleCallback']
)->name('google.callback');

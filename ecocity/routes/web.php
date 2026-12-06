<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

// Публичные маршруты (модуль A)
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/about', [PublicController::class, 'about'])->name('about');
Route::get('/sitemap.xml', [PublicController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [PublicController::class, 'robots'])->name('robots');
Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer.show');
Route::post('/volunteer', [VolunteerController::class, 'store'])->name('volunteer.store');
Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
Route::view('/events', 'errors.404')->name('events.index');
Route::get('/events/{event}', fn () => abort(404))->name('events.show');

// Аутентификация (модуль B)
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Профиль (модуль B)
Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [ProfileController::class, 'showPasswordForm'])->name('profile.password');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    // Заглушки именованных маршрутов для шапки до реализации модулей C–G
    Route::get('/teams', fn () => abort(404))->name('teams.index');
    Route::get('/teams/{team}', fn () => abort(404))->name('teams.show');
    Route::get('/notifications', fn () => abort(404))->name('notifications.index');

    Route::middleware('admin')->group(function (): void {
        Route::get('/users', fn () => abort(404))->name('users.index');
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject');
        Route::get('/reports', fn () => abort(404))->name('reports.index');
        Route::get('/audit', fn () => abort(404))->name('audit.index');
    });
});

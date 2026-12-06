<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\UserController;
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

// Приглашения (публичный просмотр + подтверждение после входа)
Route::get('/invite/{token}', [InvitationController::class, 'show'])->name('invites.show');
Route::post('/invite/{token}/accept', [InvitationController::class, 'accept'])->middleware('auth')->name('invites.accept');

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

    // Команды и заявки (модуль C)
    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::get('/teams/{team}', [TeamController::class, 'show'])->name('teams.show');
    Route::get('/teams/{team}/edit', [TeamController::class, 'edit'])->name('teams.edit');
    Route::put('/teams/{team}', [TeamController::class, 'update'])->name('teams.update');
    Route::post('/teams/{team}/leave', [TeamController::class, 'leave'])->name('teams.leave');
    Route::post('/teams/{team}/kick/{member}', [TeamController::class, 'kick'])->name('teams.kick');
    Route::post('/teams/{team}/transfer-captaincy', [TeamController::class, 'transferCaptaincy'])->name('teams.transfer-captaincy');
    Route::post('/teams/{team}/apply', [TeamJoinRequestController::class, 'store'])->name('teams.apply');
    Route::post('/join-requests/{joinRequest}/withdraw', [TeamJoinRequestController::class, 'withdraw'])->name('join-requests.withdraw');
    Route::post('/join-requests/{joinRequest}/approve', [TeamJoinRequestController::class, 'approve'])->name('join-requests.approve');
    Route::post('/join-requests/{joinRequest}/reject', [TeamJoinRequestController::class, 'reject'])->name('join-requests.reject');
    Route::post('/teams/{team}/invitations', [InvitationController::class, 'store'])->name('teams.invitations.store');
    Route::post('/invitations/{invitation}/revoke', [InvitationController::class, 'revoke'])->name('invitations.revoke');
    Route::get('/notifications', fn () => abort(404))->name('notifications.index');

    Route::middleware('admin')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/export.csv', [UserController::class, 'exportCsv'])->name('users.export');
        Route::post('/users/{user}/block', [UserController::class, 'block'])->name('users.block');
        Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock');
        Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve');
        Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject');
        Route::get('/reports', fn () => abort(404))->name('reports.index');
        Route::get('/audit', fn () => abort(404))->name('audit.index');
    });
});

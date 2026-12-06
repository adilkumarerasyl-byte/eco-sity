<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditService $audit,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $password = $request->validated('password');
        $throttleKey = $email.'|'.$request->ip();
        $maxAttempts = (int) config('ecocity.login_max_attempts', 5);

        if (RateLimiter::tooManyAttempts($throttleKey, $maxAttempts)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->audit->log('login_throttled', null, 'User', null, null, ['email' => $email], $email, $request);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.login_throttled', ['seconds' => $seconds])]);
        }

        $user = User::where('email', $email)->first();

        if ($user && Hash::check($password, $user->password) && $user->is_blocked) {
            $this->audit->log('login_blocked', $user, 'User', $user->id, null, null, $email, $request);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.user_blocked')]);
        }

        if (! Auth::attempt(['email' => $email, 'password' => $password], $request->boolean('remember'))) {
            RateLimiter::hit($throttleKey, 60);
            $this->audit->log('login_failed', $user, 'User', $user?->id, null, ['email' => $email], $email, $request);

            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => __('ecocity.invalid_credentials')]);
        }

        RateLimiter::clear($throttleKey);
        $request->session()->regenerate();

        /** @var User $loggedIn */
        $loggedIn = Auth::user();
        $this->audit->log('login', $loggedIn, 'User', $loggedIn->id, null, null, $loggedIn->email, $request);

        if ($loggedIn->must_change_password) {
            return redirect()->route('profile.password')
                ->with('warning', 'Необходимо сменить временный пароль.');
        }

        return redirect()->intended('/');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('auth.register');
    }

    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = new User([
            'name' => trim($request->validated('name')),
            'email' => $request->validated('email'),
            'phone' => $request->validated('phone'),
            'password' => $request->validated('password'),
        ]);
        $user->role = UserRole::User;
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        $this->audit->log('register', $user, 'User', $user->id, null, ['email' => $user->email], $user->email, $request);

        return redirect()->intended('/teams')
            ->with('success', 'Регистрация успешно завершена! Добро пожаловать в EcoCity.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            $this->audit->log('logout', $user, 'User', $user->id, null, null, $user->email, $request);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}

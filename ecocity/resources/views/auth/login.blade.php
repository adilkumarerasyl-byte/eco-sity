@extends('layouts.app')
@section('title', 'Вход — EcoCity')
@section('meta_description', 'Вход в личный кабинет волонтёра или администратора EcoCity.')

@section('content')
<div class="card auth-card">
    <h1>Вход в систему</h1>

    <form method="POST" action="{{ route('login.store') }}">
        @csrf

        <div class="form-group">
            <label for="email" class="form-label">Электронная почта</label>
            <input
                type="email"
                id="email"
                name="email"
                class="form-control"
                value="{{ old('email') }}"
                required
                autocomplete="email"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
            >
            @error('email')
                <div id="email-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Пароль</label>
            <input
                type="password"
                id="password"
                name="password"
                class="form-control"
                required
                autocomplete="current-password"
                @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
            >
            @error('password')
                <div id="password-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label class="checkbox-row">
                <input type="checkbox" name="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                <span>Запомнить меня</span>
            </label>
        </div>

        <button type="submit" class="btn btn-primary">Войти</button>
    </form>

    <p class="mt-2 text-muted">
        Ещё нет учётной записи? <a href="{{ route('register') }}">Зарегистрироваться</a>
    </p>
</div>
@endsection

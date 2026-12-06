@extends('layouts.app')
@section('title', 'Регистрация — EcoCity')
@section('meta_description', 'Создание учётной записи волонтёра на платформе EcoCity.')

@section('content')
<div class="card auth-card">
    <h1>Регистрация</h1>

    <form method="POST" action="{{ route('register.store') }}">
        @csrf

        <div class="form-group">
            <label for="name" class="form-label">Имя</label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-control"
                value="{{ old('name') }}"
                required
                minlength="2"
                maxlength="100"
                placeholder="Например: Айгерим Садыкова"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <div id="name-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="phone" class="form-label">Номер телефона</label>
            <input
                type="tel"
                id="phone"
                name="phone"
                class="form-control"
                value="{{ old('phone') }}"
                required
                placeholder="+7 (701) 123-45-67"
                @error('phone') aria-invalid="true" aria-describedby="phone-error" @enderror
            >
            @error('phone')
                <div id="phone-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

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
                placeholder="name@example.com"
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
                minlength="8"
                autocomplete="new-password"
                aria-describedby="password-help @error('password') password-error @enderror"
                @error('password') aria-invalid="true" @enderror
            >
            <div id="password-help" class="form-help">Не менее 8 символов, минимум одна буква и одна цифра.</div>
            @error('password')
                <div id="password-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password_confirmation" class="form-label">Подтверждение пароля</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                class="form-control"
                required
                autocomplete="new-password"
            >
        </div>

        <button type="submit" class="btn btn-primary">Зарегистрироваться</button>
    </form>

    <p class="mt-2 text-muted">
        Уже есть учётная запись? <a href="{{ route('login') }}">Войти</a>
    </p>
</div>
@endsection

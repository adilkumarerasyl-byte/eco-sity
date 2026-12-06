@extends('layouts.app')
@section('title', 'Смена пароля — EcoCity')
@section('meta_description', 'Смена пароля учётной записи EcoCity.')

@section('content')
<div class="card auth-card">
    <h1>Смена пароля</h1>

    <form method="POST" action="{{ route('profile.password.update') }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="current_password" class="form-label">Текущий пароль</label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                class="form-control"
                required
                autocomplete="current-password"
                @error('current_password') aria-invalid="true" aria-describedby="current-password-error" @enderror
            >
            @error('current_password')
                <div id="current-password-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="password" class="form-label">Новый пароль</label>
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
            <label for="password_confirmation" class="form-label">Подтверждение нового пароля</label>
            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                class="form-control"
                required
                autocomplete="new-password"
            >
        </div>

        <div class="flex-wrap-gap">
            <button type="submit" class="btn btn-primary">Обновить пароль</button>
            @if(!auth()->user()->must_change_password)
                <a href="{{ route('profile.show') }}" class="btn btn-secondary">Отмена</a>
            @endif
        </div>
    </form>
</div>
@endsection

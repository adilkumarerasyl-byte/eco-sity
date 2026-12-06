@extends('layouts.app')
@section('title', 'Создание команды — EcoCity')

@section('content')
<div class="card auth-card">
    <h1>Создать команду</h1>

    <form method="POST" action="{{ route('teams.store') }}">
        @csrf

        <div class="form-group">
            <label for="name" class="form-label">Название команды *</label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-control"
                value="{{ old('name') }}"
                required
                minlength="3"
                maxlength="50"
                @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
            >
            @error('name')
                <div id="name-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Описание</label>
            <textarea
                id="description"
                name="description"
                class="form-control"
                rows="4"
                maxlength="2000"
                @error('description') aria-invalid="true" aria-describedby="description-error" @enderror
            >{{ old('description') }}</textarea>
            @error('description')
                <div id="description-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="flex-wrap-gap">
            <button type="submit" class="btn btn-primary">Создать команду</button>
            <a href="{{ route('teams.index') }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection

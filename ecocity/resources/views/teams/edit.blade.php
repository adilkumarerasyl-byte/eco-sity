@extends('layouts.app')
@section('title', 'Редактирование команды — EcoCity')

@section('content')
<div class="card auth-card">
    <h1>Редактировать команду</h1>

    <form method="POST" action="{{ route('teams.update', $team->id) }}">
        @csrf
        @method('PUT')

        <div class="form-group">
            <label for="name" class="form-label">Название команды *</label>
            <input
                type="text"
                id="name"
                name="name"
                class="form-control"
                value="{{ old('name', $team->name) }}"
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
            >{{ old('description', $team->description) }}</textarea>
            @error('description')
                <div id="description-error" class="field-error">{{ $message }}</div>
            @enderror
        </div>

        <div class="flex-wrap-gap">
            <button type="submit" class="btn btn-primary">Сохранить</button>
            <a href="{{ route('teams.show', $team->id) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Редактирование мероприятия — EcoCity')

@section('content')
<div class="card">
    <h1>Редактировать мероприятие</h1>

    <form method="POST" action="{{ route('events.update', $event->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <input type="hidden" name="version" value="{{ old('version', $event->version) }}">

        <div class="grid-2">
            <div class="form-group">
                <label for="title" class="form-label">Название *</label>
                <input type="text" id="title" name="title" class="form-control" value="{{ old('title', $event->title) }}" required minlength="5" maxlength="150"
                    @error('title') aria-invalid="true" aria-describedby="title-error" @enderror>
                @error('title') <div id="title-error" class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="direction_id" class="form-label">Направление деятельности *</label>
                <select id="direction_id" name="direction_id" class="form-control" required
                    @error('direction_id') aria-invalid="true" aria-describedby="direction_id-error" @enderror>
                    @foreach($directions as $dir)
                        <option value="{{ $dir->id }}" @selected((string) old('direction_id', $event->direction_id) === (string) $dir->id)>{{ $dir->name }}</option>
                    @endforeach
                </select>
                @error('direction_id') <div id="direction_id-error" class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="description" class="form-label">Описание *</label>
            <textarea id="description" name="description" class="form-control" rows="5" required minlength="50" maxlength="10000"
                @error('description') aria-invalid="true" aria-describedby="description-error" @enderror>{{ old('description', $event->description) }}</textarea>
            @error('description') <div id="description-error" class="field-error">{{ $message }}</div> @enderror
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="location" class="form-label">Адрес места проведения *</label>
                <input type="text" id="location" name="location" class="form-control" value="{{ old('location', $event->location) }}" required maxlength="255"
                    @error('location') aria-invalid="true" aria-describedby="location-error" @enderror>
                @error('location') <div id="location-error" class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="max_participants" class="form-label">Максимальное количество участников *</label>
                <input type="number" id="max_participants" name="max_participants" class="form-control"
                    value="{{ old('max_participants', $event->max_participants) }}" required min="{{ config('ecocity.min_team_size', 2) }}" max="1000"
                    @error('max_participants') aria-invalid="true" aria-describedby="max_participants-error" @enderror>
                @error('max_participants') <div id="max_participants-error" class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="starts_at" class="form-label">Дата и время начала (Asia/Almaty) *</label>
                <input type="datetime-local" id="starts_at" name="starts_at" class="form-control"
                    value="{{ old('starts_at', \App\Support\DateTimeHelper::formatInputAlmaty($event->starts_at)) }}" required
                    @error('starts_at') aria-invalid="true" aria-describedby="starts_at-error" @enderror>
                @error('starts_at') <div id="starts_at-error" class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="ends_at" class="form-label">Дата и время окончания (Asia/Almaty) *</label>
                <input type="datetime-local" id="ends_at" name="ends_at" class="form-control"
                    value="{{ old('ends_at', \App\Support\DateTimeHelper::formatInputAlmaty($event->ends_at)) }}" required
                    @error('ends_at') aria-invalid="true" aria-describedby="ends_at-error" @enderror>
                @error('ends_at') <div id="ends_at-error" class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="grid-2">
            <div class="form-group">
                <label for="registration_starts_at" class="form-label">Начало регистрации (Asia/Almaty) *</label>
                <input type="datetime-local" id="registration_starts_at" name="registration_starts_at" class="form-control"
                    value="{{ old('registration_starts_at', \App\Support\DateTimeHelper::formatInputAlmaty($event->registration_starts_at)) }}" required
                    @error('registration_starts_at') aria-invalid="true" aria-describedby="registration_starts_at-error" @enderror>
                @error('registration_starts_at') <div id="registration_starts_at-error" class="field-error">{{ $message }}</div> @enderror
            </div>

            <div class="form-group">
                <label for="registration_ends_at" class="form-label">Окончание регистрации (Asia/Almaty) *</label>
                <input type="datetime-local" id="registration_ends_at" name="registration_ends_at" class="form-control"
                    value="{{ old('registration_ends_at', \App\Support\DateTimeHelper::formatInputAlmaty($event->registration_ends_at)) }}" required
                    @error('registration_ends_at') aria-invalid="true" aria-describedby="registration_ends_at-error" @enderror>
                @error('registration_ends_at') <div id="registration_ends_at-error" class="field-error">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="form-group">
            <label for="image" class="form-label">Новое изображение (JPEG, PNG, WebP, до 2 МБ, мин. 800×450)</label>
            <input type="file" id="image" name="image" class="form-control" accept="image/jpeg,image/png,image/webp"
                @error('image') aria-invalid="true" aria-describedby="image-error" @enderror>
            @error('image') <div id="image-error" class="field-error">{{ $message }}</div> @enderror
        </div>

        @if($event->image_full)
            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                    <span>Удалить текущее изображение</span>
                </label>
            </div>
        @endif

        <div class="flex-wrap-gap">
            <button type="submit" class="btn btn-primary">Сохранить изменения</button>
            <a href="{{ route('events.show', $event->id) }}" class="btn btn-secondary">Отмена</a>
        </div>
    </form>
</div>
@endsection

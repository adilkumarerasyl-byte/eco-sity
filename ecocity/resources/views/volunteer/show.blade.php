@extends('layouts.app')
@section('title', 'Как стать волонтёром — EcoCity')
@section('meta_description', 'Пошаговая инструкция для новых волонтёров и форма предварительной заявки EcoCity.')
@section('canonical', url('/volunteer'))
@section('og_tags')
<meta property="og:title" content="Как стать волонтёром — EcoCity">
<meta property="og:description" content="Присоединяйтесь к волонтёрскому движению EcoCity в пять простых шагов.">
<meta property="og:image" content="{{ url('/assets/images/volunteer.jpg') }}">
<meta property="og:url" content="{{ url('/volunteer') }}">
@endsection

@section('content')
<h1>Как стать волонтёром</h1>

<div class="grid-2 mb-3">
    <div class="card">
        <h2>Пять шагов к участию</h2>
        <ol>
            <li class="mb-1">Ознакомиться с деятельностью EcoCity.</li>
            <li class="mb-1">Подать предварительную заявку на вступление в сообщество волонтёров (или сразу зарегистрироваться на платформе).</li>
            <li class="mb-1">Создать команду или присоединиться к существующей.</li>
            <li class="mb-1">Выбрать подходящее экологическое мероприятие.</li>
            <li class="mb-1">Принять участие в мероприятии в составе команды.</li>
        </ol>
    </div>
    <div class="card">
        <img src="/assets/images/volunteer.jpg" alt="Волонтёры EcoCity" class="event-card-img">
        <p class="text-muted">Участие в мероприятиях проходит только в составе команд — так удобнее координировать работу на площадке.</p>
    </div>
</div>

@auth
    <div class="card section-mint">
        <h2>Вы уже участник сообщества</h2>
        <p>Вы уже авторизованы на платформе EcoCity. Перейдите в раздел команд, чтобы создать свою команду или присоединиться к существующей.</p>
        <a href="{{ route('teams.index') }}" class="btn btn-primary">Перейти к командам</a>
    </div>
@else
    <div class="card">
        <h2>Предварительная заявка волонтёра</h2>
        <p class="text-muted">Поля, отмеченные звёздочкой (*), обязательны для заполнения.</p>

        @if(session('existing_user_hint'))
            <div class="alert alert-warning">
                Этот адрес электронной почты уже зарегистрирован. <a href="{{ route('login') }}">Войти в систему</a>
            </div>
        @endif

        <form method="POST" action="{{ route('volunteer.store') }}">
            @csrf

            <div class="honeypot-field" aria-hidden="true">
                <label for="website">Оставьте это поле пустым</label>
                <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="full_name" class="form-label">Имя и фамилия *</label>
                    <input
                        type="text"
                        id="full_name"
                        name="full_name"
                        class="form-control"
                        value="{{ old('full_name') }}"
                        required
                        minlength="2"
                        maxlength="100"
                        placeholder="Например: Айгерим Садыкова"
                        @error('full_name') aria-invalid="true" aria-describedby="full_name-error" @enderror
                    >
                    @error('full_name')
                        <div id="full_name-error" class="field-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Электронная почта *</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        class="form-control"
                        value="{{ old('email') }}"
                        required
                        placeholder="name@example.com"
                        @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                    >
                    @error('email')
                        <div id="email-error" class="field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="phone" class="form-label">Номер телефона *</label>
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
                    <label for="direction_id" class="form-label">Предпочтительное направление *</label>
                    <select
                        id="direction_id"
                        name="direction_id"
                        class="form-control"
                        required
                        @error('direction_id') aria-invalid="true" aria-describedby="direction_id-error" @enderror
                    >
                        <option value="">Выберите направление</option>
                        @foreach($directions as $dir)
                            <option value="{{ $dir->id }}" @selected((string) old('direction_id') === (string) $dir->id)>
                                {{ $dir->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('direction_id')
                        <div id="direction_id-error" class="field-error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <fieldset class="form-group">
                <legend class="form-label">Формат участия *</legend>
                <label class="checkbox-row">
                    <input
                        type="radio"
                        name="participation_format"
                        value="individual"
                        @checked(old('participation_format', 'individual') === 'individual')
                        required
                    >
                    <span>Индивидуальное участие</span>
                </label>
                <label class="checkbox-row">
                    <input
                        type="radio"
                        name="participation_format"
                        value="team"
                        @checked(old('participation_format') === 'team')
                    >
                    <span>Участие в составе команды</span>
                </label>
                @error('participation_format')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </fieldset>

            <div class="form-group">
                <label for="team_name" class="form-label">Название команды (обязательно при выборе участия в составе команды)</label>
                <input
                    type="text"
                    id="team_name"
                    name="team_name"
                    class="form-control"
                    value="{{ old('team_name') }}"
                    maxlength="100"
                    placeholder="Например: Зелёный патруль"
                    @error('team_name') aria-invalid="true" aria-describedby="team_name-error" @enderror
                >
                @error('team_name')
                    <div id="team_name-error" class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <fieldset class="form-group">
                <legend class="form-label">Удобное время для участия * (выберите минимум один вариант)</legend>
                @php $oldTimes = (array) old('preferred_times', []); @endphp
                @foreach(['Будние дни утром', 'Будние дни вечером', 'Выходные дни'] as $timeOption)
                    <label class="checkbox-row">
                        <input
                            type="checkbox"
                            name="preferred_times[]"
                            value="{{ $timeOption }}"
                            @checked(in_array($timeOption, $oldTimes, true))
                        >
                        <span>{{ $timeOption }}</span>
                    </label>
                @endforeach
                @error('preferred_times')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </fieldset>

            <div class="form-group">
                <label for="comment" class="form-label">Комментарий</label>
                <textarea
                    id="comment"
                    name="comment"
                    class="form-control"
                    rows="3"
                    maxlength="1000"
                    @error('comment') aria-invalid="true" aria-describedby="comment-error" @enderror
                >{{ old('comment') }}</textarea>
                @error('comment')
                    <div id="comment-error" class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label class="checkbox-row">
                    <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                    <span>Я согласен(на) на обработку персональных данных *</span>
                </label>
                @error('consent')
                    <div class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <button type="submit" class="btn btn-primary">Отправить заявку</button>
        </form>
    </div>
@endauth
@endsection

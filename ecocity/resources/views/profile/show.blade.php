@extends('layouts.app')
@section('title', 'Профиль — EcoCity')
@section('meta_description', 'Личный профиль, команда и история участия в мероприятиях EcoCity.')

@section('content')
<h1>Профиль пользователя</h1>

<div class="grid-2">
    <div class="card">
        <h2>Личные данные</h2>
        <p><strong>Роль:</strong> {{ $user->role->label() }}</p>
        <p><strong>Дата регистрации:</strong> {{ \App\Support\DateTimeHelper::formatAlmaty($user->created_at) }}</p>
        <p>
            <strong>Команда:</strong>
            @if($membership && $membership->team)
                <a href="{{ route('teams.show', $membership->team->id) }}">{{ $membership->team->name }}</a>
                @if($membership->is_captain)
                    <span class="badge badge-success">Капитан</span>
                @endif
            @else
                <span class="text-muted">Не состоит в команде</span>
            @endif
        </p>

        @if($application)
            <div class="section-mint mt-2 mb-2">
                <h3 class="mb-1">Предпочтения из заявки волонтёра</h3>
                <p class="mb-1"><strong>Направление:</strong> {{ $application->direction->name ?? '—' }}</p>
                <p class="mb-1"><strong>Формат:</strong> {{ $application->participation_format->label() }}</p>
                <p class="mb-0"><strong>Удобное время:</strong> {{ implode(', ', $application->preferred_times ?? []) }}</p>
            </div>
        @endif

        <form method="POST" action="{{ route('profile.update') }}" class="mt-2">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label for="name" class="form-label">Имя</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    class="form-control"
                    value="{{ old('name', $user->name) }}"
                    required
                    @error('name') aria-invalid="true" aria-describedby="name-error" @enderror
                >
                @error('name')
                    <div id="name-error" class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="form-group">
                <label for="phone" class="form-label">Телефон</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    class="form-control"
                    value="{{ old('phone', $user->formattedPhone()) }}"
                    required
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
                    value="{{ old('email', $user->email) }}"
                    required
                    @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                >
                @error('email')
                    <div id="email-error" class="field-error">{{ $message }}</div>
                @enderror
            </div>

            <div class="flex-wrap-gap">
                <button type="submit" class="btn btn-primary">Сохранить изменения</button>
                <a href="{{ route('profile.password') }}" class="btn btn-secondary">Сменить пароль</a>
            </div>
        </form>
    </div>

    <div class="card">
        <h2>Мои мероприятия</h2>

        <h3>Предстоящие мероприятия</h3>
        @if($upcomingEvents->isEmpty())
            <p class="text-muted">Нет предстоящих мероприятий, в состав регистрации которых вы включены.</p>
        @else
            <ul class="mb-3">
                @foreach($upcomingEvents as $entry)
                    @php $ev = $entry->registration->event; @endphp
                    <li class="mb-1">
                        <a href="{{ route('events.show', $ev->id) }}">{{ $ev->title }}</a>
                        — {{ \App\Support\DateTimeHelper::formatAlmaty($ev->starts_at) }}
                        <span class="badge">{{ $ev->status->label() }}</span>
                    </li>
                @endforeach
            </ul>
        @endif

        <h3>История участия</h3>
        @if($pastEvents->isEmpty())
            <p class="text-muted">Пока нет завершённых мероприятий с вашим участием.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Мероприятие</th>
                            <th>Дата</th>
                            <th>Отметка</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($pastEvents as $entry)
                            @php $ev = $entry->registration->event; @endphp
                            <tr>
                                <td><a href="{{ route('events.show', $ev->id) }}">{{ $ev->title }}</a></td>
                                <td>{{ \App\Support\DateTimeHelper::formatAlmaty($ev->starts_at) }}</td>
                                <td>
                                    @if($entry->attended === true)
                                        <span class="badge badge-success">Присутствовал</span>
                                    @elseif($entry->attended === false)
                                        <span class="badge badge-danger">Отсутствовал</span>
                                    @else
                                        <span class="badge">Не отмечено</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection

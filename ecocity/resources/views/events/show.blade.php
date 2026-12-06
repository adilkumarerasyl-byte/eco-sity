@extends('layouts.app')
@section('title', $event->title . ' — EcoCity')
@section('meta_description', $metaDescription)
@section('canonical', route('events.show', $event->id))
@section('og_tags')
<meta property="og:title" content="{{ $event->title }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ url($event->fullImageUrl()) }}">
<meta property="og:url" content="{{ route('events.show', $event->id) }}">
@endsection

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">{{ $event->title }}</h1>
    <span class="badge">{{ $event->direction->name }}</span>
    <span class="badge @if($event->status->value === 'registration_open') badge-success @elseif($event->status->value === 'cancelled') badge-danger @elseif($event->status->value === 'completed') badge-blue @else badge-warning @endif">
        {{ $event->status->label() }}
    </span>

    @if($isAdmin)
        <a href="{{ route('events.edit', $event->id) }}" class="btn btn-secondary btn-sm">Редактировать</a>
        @if($event->status === \App\Enums\EventStatus::Draft)
            <form method="POST" action="{{ route('events.destroy', $event->id) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger btn-sm">Удалить черновик</button>
            </form>
        @endif
    @endif
</div>

<img src="{{ $event->fullImageUrl() }}" alt="{{ $event->title }}" class="event-hero-img">

@if($event->status === \App\Enums\EventStatus::Cancelled && $event->cancellation_reason)
    <div class="alert alert-danger">
        <strong>Мероприятие отменено.</strong> Причина: {{ $event->cancellation_reason }}
    </div>
@endif

<div class="grid-2 mb-3">
    <div class="card">
        <h2>Информация о мероприятии</h2>
        <p>{!! nl2br(e($event->description)) !!}</p>
        <p>
            <strong>Дата и время проведения:</strong>
            {{ \App\Support\DateTimeHelper::formatAlmaty($event->starts_at) }} — {{ \App\Support\DateTimeHelper::formatAlmaty($event->ends_at) }}
            ({{ $event->starts_at->diffInHours($event->ends_at) }} ч.)<br>
            <strong>Адрес:</strong> {{ $event->location }}<br>
            <strong>Период регистрации:</strong>
            {{ \App\Support\DateTimeHelper::formatAlmaty($event->registration_starts_at) }} — {{ \App\Support\DateTimeHelper::formatAlmaty($event->registration_ends_at) }}<br>
            <strong>Места:</strong> занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }} из {{ $event->max_participants }}<br>
            <strong>Команд в листе ожидания:</strong> {{ $event->waitlisted_registrations_count }}
        </p>

        @guest
            <div class="section-mint mt-2">
                <p class="mb-1">Чтобы зарегистрировать команду на мероприятие, необходимо войти в систему.</p>
                <a href="{{ route('login') }}" class="btn btn-primary btn-sm">Войти</a>
            </div>
        @elseif(!$isAdmin)
            <div class="section-mint mt-2">
                @if(!$userTeam)
                    <p class="mb-1">Участие возможно только в составе команды.</p>
                    <a href="{{ route('teams.index') }}" class="btn btn-primary btn-sm">Найти или создать команду</a>
                @elseif(!$isCaptain)
                    @if($teamActiveReg)
                        <p class="mb-1">
                            Ваша команда <strong>«{{ $userTeam->name }}»</strong>:
                            <span class="badge">{{ $teamActiveReg->status->label() }}</span>
                        </p>
                        @if($teamActiveReg->status === \App\Enums\RegistrationStatus::Confirmed)
                            <p class="mb-0">
                                {{ $userInSnapshot ? 'Вы включены в состав участников этой регистрации.' : 'Вы не включены в снимок состава этой регистрации.' }}
                            </p>
                        @endif
                    @else
                        <p class="mb-0">Ваша команда «{{ $userTeam->name }}» пока не зарегистрирована на это мероприятие.</p>
                    @endif
                @else
                    @if($teamActiveReg)
                        <p class="mb-1">
                            Статус вашей команды <strong>«{{ $userTeam->name }}»</strong>:
                            <span class="badge">{{ $teamActiveReg->status->label() }}</span>
                            @if($waitlistPosition)
                                (позиция в очереди: <strong>{{ $waitlistPosition }}</strong>)
                            @endif
                        </p>
                        @if($event->isRegistrationPeriodActive())
                            <form method="POST" action="{{ route('events.cancel-registration', $event->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-danger btn-sm">
                                    {{ $teamActiveReg->status === \App\Enums\RegistrationStatus::Waitlisted ? 'Выйти из листа ожидания' : 'Отменить регистрацию' }}
                                </button>
                            </form>
                        @endif
                    @elseif($event->status === \App\Enums\EventStatus::RegistrationOpen && $event->registration_starts_at->isFuture())
                        <p class="mb-0"><strong>Регистрация начнётся {{ \App\Support\DateTimeHelper::formatAlmaty($event->registration_starts_at) }}</strong></p>
                    @elseif($event->isRegistrationPeriodActive())
                        <div class="flex-wrap-gap">
                            <form method="POST" action="{{ route('events.register', $event->id) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary btn-sm">Зарегистрировать команду ({{ $userTeam->activeMembers->count() }} чел.)</button>
                            </form>
                            @if(session('offer_waitlist') || $event->freeSeats() < $userTeam->activeMembers->count())
                                <form method="POST" action="{{ route('events.waitlist', $event->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">Встать в лист ожидания</button>
                                </form>
                            @endif
                        </div>
                    @else
                        <p class="mb-0 text-muted">Регистрация на это мероприятие недоступна.</p>
                    @endif
                @endif
            </div>
        @endguest
    </div>

    <div class="card">
        <h2>Подтверждённые команды</h2>
        @if($event->confirmedRegistrations->isEmpty())
            <p class="text-muted">Пока нет подтверждённых команд.</p>
        @else
            <ul>
                @foreach($event->confirmedRegistrations as $reg)
                    <li class="mb-1">
                        <strong>{{ $reg->team->name }}</strong> — {{ $reg->team_size }} чел.
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</div>

@if($isAdmin)
    <div class="card mb-3">
        <h2>Управление статусом (администратор)</h2>
        @php $allowed = $event->status->allowedTransitions(); @endphp
        @if(empty($allowed))
            <p class="text-muted">Из статуса «{{ $event->status->label() }}» переходы не предусмотрены.</p>
        @else
            <form method="POST" action="{{ route('events.status', $event->id) }}">
                @csrf
                <div class="grid-2">
                    <div class="form-group">
                        <label for="status" class="form-label">Новый статус</label>
                        <select id="status" name="status" class="form-control" required>
                            @foreach($allowed as $next)
                                <option value="{{ $next->value }}">{{ $next->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="comment" class="form-label">Комментарий / причина отмены (мин. 10 симв. при отмене)</label>
                        <input type="text" id="comment" name="comment" class="form-control">
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm">Изменить статус</button>
            </form>
        @endif
    </div>

    <div class="card mb-3">
        <h2>Все регистрации команд</h2>
        @if($allRegistrations->isEmpty())
            <p class="text-muted">Регистраций нет.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Команда</th>
                            <th>Статус</th>
                            <th>Участников</th>
                            <th>Состав (снимок)</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($allRegistrations as $reg)
                            <tr>
                                <td><a href="{{ route('teams.show', $reg->team_id) }}">{{ $reg->team->name }}</a></td>
                                <td>
                                    <span class="badge">{{ $reg->status->label() }}</span>
                                    @if($reg->exclusion_reason)
                                        <br><small class="text-muted">{{ $reg->exclusion_reason }}</small>
                                    @endif
                                </td>
                                <td>{{ $reg->team_size }}</td>
                                <td>
                                    @if($reg->members->isNotEmpty())
                                        {{ $reg->members->map(fn ($m) => $m->user->name)->implode(', ') }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($reg->status->isActive())
                                        <details>
                                            <summary class="btn btn-danger btn-sm">Исключить</summary>
                                            <form method="POST" action="{{ route('events.exclude-team', [$event->id, $reg->id]) }}" class="mt-1">
                                                @csrf
                                                <div class="form-group">
                                                    <label for="excl-{{ $reg->id }}" class="form-label">Причина (мин. 5 симв.)</label>
                                                    <input type="text" id="excl-{{ $reg->id }}" name="reason" class="form-control" required minlength="5">
                                                </div>
                                                <button type="submit" class="btn btn-danger btn-sm">Подтвердить</button>
                                            </form>
                                        </details>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    @if($event->status === \App\Enums\EventStatus::Completed)
        <div class="card mb-3">
            <h2>Отметка присутствия участников</h2>
            @php
                $confirmedRegs = $allRegistrations->where('status', \App\Enums\RegistrationStatus::Confirmed);
                $editable = $event->isAttendanceEditable();
            @endphp
            @if($confirmedRegs->isEmpty())
                <p class="text-muted">Нет подтверждённых участников.</p>
            @else
                <form method="POST" action="{{ route('events.attendance', $event->id) }}">
                    @csrf
                    @foreach($confirmedRegs as $reg)
                        <h3>{{ $reg->team->name }}</h3>
                        @foreach($reg->members as $member)
                            <label class="checkbox-row">
                                <input type="checkbox" name="attended[]" value="{{ $member->id }}"
                                    @checked($member->attended === true) @disabled(!$editable)>
                                <span>{{ $member->user->name }} ({{ $member->attended === true ? 'Присутствовал' : ($member->attended === false ? 'Отсутствовал' : 'Не отмечено') }})</span>
                            </label>
                        @endforeach
                    @endforeach
                    @if($editable)
                        <button type="submit" class="btn btn-primary btn-sm mt-2">Сохранить отметки присутствия</button>
                    @else
                        <p class="text-muted mt-2">Срок редактирования отметок присутствия (7 дней после окончания) истёк.</p>
                    @endif
                </form>
            @endif
        </div>
    @endif

    <div class="card">
        <h2>История смены статусов</h2>
        @if($statusHistories->isEmpty())
            <p class="text-muted">История переходов отсутствует.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Дата</th>
                            <th>Исполнитель</th>
                            <th>Из статуса</th>
                            <th>В статус</th>
                            <th>Комментарий</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($statusHistories as $hist)
                            <tr>
                                <td>{{ \App\Support\DateTimeHelper::formatAlmaty($hist->created_at) }}</td>
                                <td>{{ $hist->actor?->name ?? 'Система' }}</td>
                                <td>{{ $hist->from_status?->label() ?? '—' }}</td>
                                <td>{{ $hist->to_status->label() }}</td>
                                <td>{{ $hist->comment ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endif
@endsection

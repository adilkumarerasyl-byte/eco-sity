@extends('layouts.app')
@section('title', $team->name . ' — Команды — EcoCity')

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">{{ $team->name }}</h1>
    @if($team->isDisbanded())
        <span class="badge badge-danger">Расформирована {{ \App\Support\DateTimeHelper::formatAlmaty($team->disbanded_at) }}</span>
    @endif
    @if($isCaptain)
        <a href="{{ route('teams.edit', $team->id) }}" class="btn btn-secondary btn-sm">Редактировать</a>
    @endif
</div>

@if($team->description)
    <div class="card mb-3">
        <p class="mb-0">{!! nl2br(e($team->description)) !!}</p>
    </div>
@endif

@if(session('created_invite_url'))
    <div class="alert alert-success">
        <strong>Ссылка-приглашение создана (показывается только один раз):</strong><br>
        <code>{{ session('created_invite_url') }}</code>
    </div>
@endif

<div class="grid-2 mb-3">
    <div class="card">
        <h2>Состав команды ({{ $team->activeMembers->count() }} / {{ $maxTeamSize }})</h2>
        <p><strong>Капитан:</strong> {{ $team->captain?->name ?? '—' }}</p>

        @if($team->activeMembers->isEmpty())
            <p class="text-muted">В команде нет активных участников.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Участник</th>
                            <th>Дата вступления</th>
                            @if($isCaptain)
                                <th>Действия</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($team->activeMembers as $member)
                            <tr>
                                <td>
                                    {{ $member->user->name }}
                                    @if($member->is_captain)
                                        <span class="badge badge-success">Капитан</span>
                                    @endif
                                </td>
                                <td>{{ \App\Support\DateTimeHelper::formatAlmaty($member->joined_at) }}</td>
                                @if($isCaptain)
                                    <td>
                                        @if(!$member->is_captain)
                                            <form method="POST" action="{{ route('teams.kick', [$team->id, $member->user_id]) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-danger btn-sm">Исключить</button>
                                            </form>
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if(!$isAdmin && !$team->isDisbanded())
            <div class="mt-2">
                @if($userMembership && $userMembership->team_id === $team->id)
                    <form method="POST" action="{{ route('teams.leave', $team->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-danger btn-sm">
                            {{ $isCaptain && $team->activeMembers->count() === 1 ? 'Покинуть и расформировать команду' : 'Покинуть команду' }}
                        </button>
                    </form>
                @elseif(!$userMembership)
                    @if($pendingJoinRequest)
                        <p class="mb-1"><strong>Ваша заявка на рассмотрении</strong> (подана {{ \App\Support\DateTimeHelper::formatAlmaty($pendingJoinRequest->created_at) }}).</p>
                        <form method="POST" action="{{ route('join-requests.withdraw', $pendingJoinRequest->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-secondary btn-sm">Отозвать заявку</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('teams.apply', $team->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary">Подать заявку на вступление</button>
                        </form>
                    @endif
                @endif
            </div>
        @endif
    </div>

    <div class="card">
        <h2>Регистрации на мероприятия</h2>
        @if($team->registrations->isEmpty())
            <p class="text-muted">У команды пока нет регистраций на мероприятия.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Мероприятие</th>
                            <th>Дата</th>
                            <th>Статус</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($team->registrations as $reg)
                            <tr>
                                <td><a href="{{ route('events.show', $reg->event->id) }}">{{ $reg->event->title }}</a></td>
                                <td>{{ \App\Support\DateTimeHelper::formatAlmaty($reg->event->starts_at) }}</td>
                                <td><span class="badge">{{ $reg->status->label() }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

@if($isCaptain)
    <div class="grid-2 mb-3">
        <div class="card">
            <h2>Заявки на вступление</h2>
            @if($pendingRequests->isEmpty())
                <p class="text-muted">Новых заявок нет.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Пользователь</th>
                                <th>Дата</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($pendingRequests as $req)
                                <tr>
                                    <td>
                                        <strong>{{ $req->user->name }}</strong><br>
                                        <small class="text-muted">{{ $req->user->email }}</small>
                                    </td>
                                    <td>{{ \App\Support\DateTimeHelper::formatAlmaty($req->created_at) }}</td>
                                    <td>
                                        <div class="flex-wrap-gap">
                                            <form method="POST" action="{{ route('join-requests.approve', $req->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-primary btn-sm">Одобрить</button>
                                            </form>
                                            <form method="POST" action="{{ route('join-requests.reject', $req->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-danger btn-sm">Отклонить</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="flex-wrap-gap mb-2">
                <h2 class="mb-0">Приглашения</h2>
                <form method="POST" action="{{ route('teams.invitations.store', $team->id) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary btn-sm">Создать приглашение</button>
                </form>
            </div>

            @if($invitations->isEmpty())
                <p class="text-muted">Приглашений ещё не создавалось.</p>
            @else
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Создано</th>
                                <th>Истекает</th>
                                <th>Использований</th>
                                <th>Статус</th>
                                <th>Действия</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($invitations as $inv)
                                <tr>
                                    <td>{{ \App\Support\DateTimeHelper::formatAlmaty($inv->created_at) }}</td>
                                    <td>{{ \App\Support\DateTimeHelper::formatAlmaty($inv->expires_at) }}</td>
                                    <td>{{ $inv->uses_count }} / {{ $inv->max_uses }}</td>
                                    <td><span class="badge">{{ $inv->statusLabel() }}</span></td>
                                    <td>
                                        @if($inv->isValid())
                                            <form method="POST" action="{{ route('invitations.revoke', $inv->id) }}">
                                                @csrf
                                                <button type="submit" class="btn btn-danger btn-sm">Отозвать</button>
                                            </form>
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
    </div>

    @if($team->activeMembers->count() > 1)
        <div class="card mb-3">
            <h2>Передача прав капитана</h2>
            <form method="POST" action="{{ route('teams.transfer-captaincy', $team->id) }}">
                @csrf
                <div class="grid-2">
                    <div class="form-group">
                        <label for="new_captain_id" class="form-label">Новый капитан</label>
                        <select id="new_captain_id" name="new_captain_id" class="form-control" required>
                            @foreach($team->activeMembers as $member)
                                @if(!$member->is_captain)
                                    <option value="{{ $member->user_id }}">{{ $member->user->name }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="current_password" class="form-label">Текущий пароль для подтверждения</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                </div>
                <button type="submit" class="btn btn-secondary">Передать права капитана</button>
            </form>
        </div>
    @endif
@endif

@if($isAdmin)
    <div class="card">
        <h2>История членства (администратор)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Пользователь</th>
                        <th>Вступил</th>
                        <th>Вышел</th>
                        <th>Причина</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($membershipHistory as $hist)
                        <tr>
                            <td>{{ $hist->user->name }} @if($hist->is_captain)<span class="badge">Капитан</span>@endif</td>
                            <td>{{ \App\Support\DateTimeHelper::formatAlmaty($hist->joined_at) }}</td>
                            <td>{{ $hist->left_at ? \App\Support\DateTimeHelper::formatAlmaty($hist->left_at) : 'Активен' }}</td>
                            <td>{{ $hist->leave_reason?->label() ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@extends('layouts.app')
@section('title', 'Пользователи — EcoCity')

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">Пользователи</h1>
    <a href="{{ route('users.export', request()->query()) }}" class="btn btn-secondary btn-sm">Экспорт в CSV</a>
</div>

<form method="GET" action="{{ route('users.index') }}" class="card mb-3">
    <div class="filter-bar">
        <div class="form-group mb-0">
            <label for="search" class="form-label">Поиск (имя, email, телефон)</label>
            <input type="text" id="search" name="search" class="form-control" value="{{ $search }}" placeholder="Имя, email или телефон">
        </div>

        <div class="form-group mb-0">
            <label for="team_filter" class="form-label">Команда</label>
            <select id="team_filter" name="team_filter" class="form-control">
                <option value="">Все</option>
                <option value="in_team" @selected($teamFilter === 'in_team')>В команде</option>
                <option value="no_team" @selected($teamFilter === 'no_team')>Без команды</option>
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="status_filter" class="form-label">Статус</label>
            <select id="status_filter" name="status_filter" class="form-control">
                <option value="">Все</option>
                <option value="active" @selected($statusFilter === 'active')>Активен</option>
                <option value="blocked" @selected($statusFilter === 'blocked')>Заблокирован</option>
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="sort" class="form-label">Сортировка</label>
            <div class="flex-wrap-gap">
                <select id="sort" name="sort" class="form-control">
                    <option value="created_at" @selected($sort === 'created_at')>Дата регистрации</option>
                    <option value="name" @selected($sort === 'name')>Имя</option>
                </select>
                <select name="dir" aria-label="Направление сортировки" class="form-control">
                    <option value="desc" @selected($dir === 'desc')>По убыванию</option>
                    <option value="asc" @selected($dir === 'asc')>По возрастанию</option>
                </select>
            </div>
        </div>
    </div>

    <div class="flex-wrap-gap mt-2">
        <button type="submit" class="btn btn-primary btn-sm">Применить</button>
        <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
    </div>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Имя</th>
                <th>Телефон</th>
                <th>Email</th>
                <th>Команда</th>
                <th>Статус</th>
                <th>Регистрация</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $user)
                <tr>
                    <td>
                        <strong>{{ $user->name }}</strong>
                        @if($user->isAdmin())
                            <span class="badge badge-blue">Админ</span>
                        @endif
                    </td>
                    <td>{{ $user->formattedPhone() }}</td>
                    <td>{{ $user->email }}</td>
                    <td>
                        @if($user->activeMembership && $user->activeMembership->team)
                            <a href="{{ route('teams.show', $user->activeMembership->team->id) }}">{{ $user->activeMembership->team->name }}</a>
                            @if($user->activeMembership->is_captain)
                                <span class="badge badge-success">Капитан</span>
                            @endif
                        @else
                            <span class="text-muted">Без команды</span>
                        @endif
                    </td>
                    <td>
                        @if($user->is_blocked)
                            <span class="badge badge-danger">Заблокирован</span>
                            @if($user->blocked_reason)
                                <br><small class="text-muted">{{ $user->blocked_reason }}</small>
                            @endif
                        @else
                            <span class="badge badge-success">Активен</span>
                        @endif
                    </td>
                    <td>{{ \App\Support\DateTimeHelper::formatAlmaty($user->created_at) }}</td>
                    <td>
                        @if(!$user->isAdmin())
                            @if($user->is_blocked)
                                <form method="POST" action="{{ route('users.unblock', $user->id) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-secondary btn-sm">Разблокировать</button>
                                </form>
                            @else
                                <details>
                                    <summary class="btn btn-danger btn-sm">Заблокировать</summary>
                                    <form method="POST" action="{{ route('users.block', $user->id) }}" class="mt-1">
                                        @csrf
                                        <div class="form-group">
                                            <label for="block-reason-{{ $user->id }}" class="form-label">Причина (мин. 5 симв.)</label>
                                            <input type="text" id="block-reason-{{ $user->id }}" name="reason" class="form-control" required minlength="5">
                                        </div>
                                        <button type="submit" class="btn btn-danger btn-sm">Подтвердить</button>
                                    </form>
                                </details>
                            @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-muted">Пользователи не найдены.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $users->links() }}
@endsection

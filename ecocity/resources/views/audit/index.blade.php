@extends('layouts.app')
@section('title', 'Журнал аудита — EcoCity')

@section('content')
<h1>Журнал аудита</h1>

<form method="GET" action="{{ route('audit.index') }}" class="card mb-3">
    <div class="filter-bar">
        <div class="form-group mb-0">
            <label for="user_id" class="form-label">Пользователь</label>
            <select id="user_id" name="user_id" class="form-control">
                <option value="">Все</option>
                <option value="system" @selected($userId === 'system')>Система</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" @selected((string) $userId === (string) $u->id)>{{ $u->name }} ({{ $u->email }})</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="entity_type" class="form-label">Тип объекта</label>
            <select id="entity_type" name="entity_type" class="form-control">
                <option value="">Все типы</option>
                @foreach($entityTypes as $type)
                    <option value="{{ $type }}" @selected($entityType === $type)>{{ $type }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="action" class="form-label">Действие</label>
            <select id="action" name="action" class="form-control">
                <option value="">Все действия</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" @selected($action === $act)>{{ $act }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="date_from" class="form-label">Период с / по</label>
            <div class="flex-wrap-gap">
                <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $dateFrom }}">
                <input type="date" aria-label="Дата по" name="date_to" class="form-control" value="{{ $dateTo }}">
            </div>
        </div>
    </div>

    <div class="flex-wrap-gap mt-2">
        <button type="submit" class="btn btn-primary btn-sm">Применить</button>
        <a href="{{ route('audit.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
    </div>
</form>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Дата и время</th>
                <th>Пользователь</th>
                <th>Действие</th>
                <th>Объект</th>
                <th>Изменения</th>
                <th>IP-адрес</th>
            </tr>
        </thead>
        <tbody>
            @forelse($logs as $log)
                <tr>
                    <td>{{ \App\Support\DateTimeHelper::formatAlmaty($log->created_at) }}</td>
                    <td>{{ $log->user?->name ?? $log->actor_label ?? 'Система' }}</td>
                    <td><code>{{ $log->action }}</code></td>
                    <td>{{ $log->entity_type ? "{$log->entity_type} #{$log->entity_id}" : '—' }}</td>
                    <td>
                        @if($log->old_values)
                            <div><small>Было: <code>{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE) }}</code></small></div>
                        @endif
                        @if($log->new_values)
                            <div><small>Стало: <code>{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE) }}</code></small></div>
                        @endif
                        @if(!$log->old_values && !$log->new_values)
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>{{ $log->ip_address ?? '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-muted">Записи в журнале аудита не найдены.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

{{ $logs->links() }}
@endsection

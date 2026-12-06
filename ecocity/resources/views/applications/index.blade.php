@extends('layouts.app')
@section('title', 'Заявки волонтёров — EcoCity')
@section('meta_description', 'Рассмотрение предварительных заявок волонтёров администратором EcoCity.')

@section('content')
<h1>Заявки волонтёров</h1>

<form method="GET" action="{{ route('applications.index') }}" class="card mb-3">
    <div class="filter-bar">
        <div class="form-group mb-0">
            <label for="status" class="form-label">Статус</label>
            <select id="status" name="status" class="form-control">
                <option value="all" @selected($currentStatus === 'all')>Все статусы</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($currentStatus === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="search" class="form-label">Поиск (имя или email)</label>
            <input type="text" id="search" name="search" class="form-control" value="{{ $search }}" placeholder="Имя или email">
        </div>

        <div class="flex-wrap-gap">
            <button type="submit" class="btn btn-primary">Применить</button>
            <a href="{{ route('applications.index') }}" class="btn btn-secondary">Сбросить</a>
        </div>
    </div>
</form>

@if($applications->isEmpty())
    <div class="card">
        <p class="text-muted">Заявок по заданным параметрам не найдено.</p>
    </div>
@else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>№</th>
                    <th>Заявитель</th>
                    <th>Контакты</th>
                    <th>Формат / Команда</th>
                    <th>Направление и время</th>
                    <th>Статус</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                @foreach($applications as $app)
                    <tr>
                        <td>{{ $app->id }}</td>
                        <td>
                            <strong>{{ $app->full_name }}</strong><br>
                            <small class="text-muted">{{ \App\Support\DateTimeHelper::formatAlmaty($app->created_at) }}</small>
                            @if($app->comment)
                                <div class="mt-1"><small>{{ $app->comment }}</small></div>
                            @endif
                        </td>
                        <td>
                            {{ $app->email }}<br>
                            {{ \App\Support\PhoneNormalizer::format($app->phone) }}
                        </td>
                        <td>
                            {{ $app->participation_format->label() }}
                            @if($app->team_name)
                                <br><strong>Команда:</strong> {{ $app->team_name }}
                            @endif
                        </td>
                        <td>
                            {{ $app->direction->name ?? '—' }}<br>
                            <small class="text-muted">{{ implode(', ', $app->preferred_times ?? []) }}</small>
                        </td>
                        <td>
                            <span class="badge @if($app->status->value === 'approved') badge-success @elseif($app->status->value === 'rejected') badge-danger @else badge-warning @endif">
                                {{ $app->status->label() }}
                            </span>
                            @if($app->rejection_reason)
                                <div class="mt-1"><small>Причина: {{ $app->rejection_reason }}</small></div>
                            @endif
                        </td>
                        <td>
                            @if($app->status->value === 'pending')
                                <form method="POST" action="{{ route('applications.approve', $app->id) }}" class="mb-1">
                                    @csrf
                                    <button type="submit" class="btn btn-primary btn-sm">Одобрить</button>
                                </form>

                                <details>
                                    <summary class="btn btn-danger btn-sm">Отклонить</summary>
                                    <form method="POST" action="{{ route('applications.reject', $app->id) }}" class="mt-1">
                                        @csrf
                                        <div class="form-group">
                                            <label for="reason-{{ $app->id }}" class="form-label">Причина (мин. 10 симв.)</label>
                                            <textarea id="reason-{{ $app->id }}" name="reason" class="form-control" rows="2" required minlength="10"></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-danger btn-sm">Подтвердить отказ</button>
                                    </form>
                                </details>
                            @else
                                <small class="text-muted">
                                    {{ $app->reviewer?->name ?? '—' }}<br>
                                    {{ \App\Support\DateTimeHelper::formatAlmaty($app->reviewed_at) }}
                                </small>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{ $applications->links() }}
@endif
@endsection

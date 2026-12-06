@extends('layouts.app')
@section('title', 'Отчёты — EcoCity')

@section('content')
<h1>Отчёты и статистика</h1>

<form method="GET" action="{{ route('reports.index') }}" class="card mb-3">
    <div class="filter-bar">
        <div class="form-group mb-0">
            <label for="date_from" class="form-label">Дата проведения с</label>
            <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $dateFrom }}">
        </div>
        <div class="form-group mb-0">
            <label for="date_to" class="form-label">Дата проведения по</label>
            <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $dateTo }}">
        </div>
        <div class="flex-wrap-gap">
            <button type="submit" class="btn btn-primary btn-sm">Сформировать</button>
            <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
        </div>
    </div>
</form>

<section class="mb-3">
    <h2>Сводный отчёт по направлениям</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Направление</th>
                    <th>Черновик</th>
                    <th>Рег. открыта</th>
                    <th>Рег. закрыта</th>
                    <th>Завершено</th>
                    <th>Отменено</th>
                    <th>Уник. команд</th>
                    <th>Уник. участников</th>
                    <th>Заполняемость</th>
                    <th>Присутствие</th>
                </tr>
            </thead>
            <tbody>
                @foreach($summary as $row)
                    <tr>
                        <td><strong>{{ $row->name }}</strong></td>
                        <td>{{ $row->draft_count }}</td>
                        <td>{{ $row->open_count }}</td>
                        <td>{{ $row->closed_count }}</td>
                        <td>{{ $row->completed_count }}</td>
                        <td>{{ $row->cancelled_count }}</td>
                        <td>{{ $row->unique_teams }}</td>
                        <td>{{ $row->unique_participants }}</td>
                        <td>{{ $row->avg_occupancy }}%</td>
                        <td>{{ $row->attendance_percent }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

<div class="grid-2">
    <section class="card">
        <h2>Топ-10 волонтёров</h2>
        @if($topVolunteers->isEmpty())
            <p class="text-muted">Нет данных о посещении мероприятий за выбранный период.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Волонтёр</th>
                            <th>Посещено</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($topVolunteers as $idx => $vol)
                            <tr>
                                <td>{{ $idx + 1 }}</td>
                                <td>{{ $vol->name }}<br><small class="text-muted">{{ $vol->email }}</small></td>
                                <td><strong>{{ $vol->attended_events }}</strong></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="card">
        <h2>Отчёты по мероприятиям</h2>
        @if($events->isEmpty())
            <p class="text-muted">Мероприятия за выбранный период не найдены.</p>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Мероприятие</th>
                            <th>Дата</th>
                            <th>Действия</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($events as $ev)
                            <tr>
                                <td>{{ $ev->title }} <span class="badge">{{ $ev->status->label() }}</span></td>
                                <td>{{ \App\Support\DateTimeHelper::formatAlmaty($ev->starts_at) }}</td>
                                <td>
                                    <div class="flex-wrap-gap">
                                        <a href="{{ route('reports.event', $ev->id) }}" class="btn btn-secondary btn-sm">Отчёт</a>
                                        <a href="{{ route('reports.event.csv', $ev->id) }}" class="btn btn-primary btn-sm">CSV</a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>
@endsection

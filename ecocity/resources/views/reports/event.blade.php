@extends('layouts.app')
@section('title', 'Отчёт по мероприятию: ' . $event->title . ' — EcoCity')

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">Отчёт: {{ $event->title }}</h1>
    <a href="{{ route('reports.event.csv', $event->id) }}" class="btn btn-primary btn-sm">Экспорт в CSV</a>
    <a href="{{ route('reports.index') }}" class="btn btn-secondary btn-sm">К сводному отчёту</a>
</div>

<div class="card mb-3">
    <p>
        <strong>Направление:</strong> {{ $event->direction->name }}<br>
        <strong>Дата:</strong> {{ \App\Support\DateTimeHelper::formatAlmaty($event->starts_at) }}<br>
        <strong>Статус:</strong> {{ $event->status->label() }}<br>
        <strong>Всего участников в снимке:</strong> {{ $total_members }} |
        <strong>Присутствовали:</strong> {{ $attended_count }} |
        <strong>Отсутствовали:</strong> {{ $absent_count }}
    </p>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Команда</th>
                <th>Участник</th>
                <th>Email</th>
                <th>Телефон</th>
                <th>Присутствие</th>
            </tr>
        </thead>
        <tbody>
            @forelse($registrations as $reg)
                @foreach($reg->members as $member)
                    <tr>
                        <td>{{ $reg->team->name }}</td>
                        <td>{{ $member->user->name }}</td>
                        <td>{{ $member->user->email }}</td>
                        <td>{{ $member->user->formattedPhone() }}</td>
                        <td>
                            @if($member->attended === true)
                                <span class="badge badge-success">Присутствовал</span>
                            @elseif($member->attended === false)
                                <span class="badge badge-danger">Отсутствовал</span>
                            @else
                                <span class="badge">Не отмечено</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            @empty
                <tr>
                    <td colspan="5" class="text-muted">Подтверждённых участников нет.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection

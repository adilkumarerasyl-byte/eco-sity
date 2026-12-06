@extends('layouts.app')
@section('title', 'Экологические мероприятия — EcoCity')
@section('meta_description', 'Список экологических мероприятий EcoCity: уборка парков, берегов водоёмов, улиц и озеленение.')
@section('canonical', request()->query('page') == 1 ? request()->fullUrlWithoutQuery(['page']) : request()->fullUrl())
@section('og_tags')
<meta property="og:title" content="Экологические мероприятия — EcoCity">
<meta property="og:description" content="Выберите экологическое мероприятие и примите участие в составе команды.">
<meta property="og:image" content="{{ url('/assets/images/event-park.jpg') }}">
<meta property="og:url" content="{{ url('/events') }}">
@endsection

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">Экологические мероприятия</h1>
    @can('create', \App\Models\Event::class)
        <a href="{{ route('events.create') }}" class="btn btn-primary">Создать мероприятие</a>
    @endcan
</div>
<p class="text-muted mb-3">Мы регулярно проводим акции по уборке и озеленению городских территорий. Выберите подходящее мероприятие и примите участие в составе команды.</p>

<form method="GET" action="{{ route('events.index') }}" class="card mb-3">
    <div class="filter-bar">
        <div class="form-group mb-0">
            <label for="direction_id" class="form-label">Направление</label>
            <select id="direction_id" name="direction_id" class="form-control">
                <option value="">Все направления</option>
                @foreach($directions as $dir)
                    <option value="{{ $dir->id }}" @selected((string) $directionId === (string) $dir->id)>{{ $dir->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="status" class="form-label">Статус</label>
            <select id="status" name="status" class="form-control">
                <option value="">Все статусы</option>
                @foreach($statuses as $st)
                    <option value="{{ $st->value }}" @selected($status === $st->value)>{{ $st->label() }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="date_from" class="form-label">Дата с</label>
            <input type="date" id="date_from" name="date_from" class="form-control" value="{{ $dateFrom }}">
        </div>

        <div class="form-group mb-0">
            <label for="date_to" class="form-label">Дата по</label>
            <input type="date" id="date_to" name="date_to" class="form-control" value="{{ $dateTo }}">
        </div>

        <div class="form-group mb-0">
            <label for="search" class="form-label">Поиск (название или адрес)</label>
            <input type="text" id="search" name="search" class="form-control" value="{{ $search }}" placeholder="Парк, набережная...">
        </div>

        <div class="form-group mb-0">
            <label for="sort" class="form-label">Сортировка</label>
            <select id="sort" name="sort" class="form-control">
                <option value="date" @selected($sort === 'date')>По дате проведения</option>
                <option value="free_seats" @selected($sort === 'free_seats')>По свободным местам</option>
            </select>
        </div>

        <div>
            <label class="checkbox-row">
                <input type="checkbox" name="has_free_slots" value="1" @checked($hasFreeSlots)>
                <span>Только со свободными местами</span>
            </label>
        </div>
    </div>

    <div class="flex-wrap-gap mt-2">
        <button type="submit" class="btn btn-primary btn-sm">Применить</button>
        <a href="{{ route('events.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
    </div>
</form>

@if($events->isEmpty())
    <div class="card">
        <p class="text-muted">Мероприятия по заданным фильтрам не найдены.</p>
    </div>
@else
    <div class="grid-3">
        @foreach($events as $event)
            <article class="card">
                <img src="{{ $event->thumbUrl() }}" alt="{{ $event->title }}" class="event-card-img">
                <div class="flex-wrap-gap mb-1">
                    <span class="badge">{{ $event->direction->name }}</span>
                    <span class="badge @if($event->status->value === 'registration_open') badge-success @elseif($event->status->value === 'cancelled') badge-danger @elseif($event->status->value === 'completed') badge-blue @else badge-warning @endif">
                        {{ $event->status->label() }}
                    </span>
                </div>

                @if(isset($teamRegistrations[$event->id]))
                    <p class="mb-1">
                        <span class="badge badge-blue">Ваша команда: {{ $teamRegistrations[$event->id]->status->label() }}</span>
                    </p>
                @endif

                <h2>{{ $event->title }}</h2>
                <p class="text-muted">{{ \Illuminate\Support\Str::limit($event->description, 200) }}</p>
                <p>
                    <strong>Дата:</strong> {{ \App\Support\DateTimeHelper::formatAlmaty($event->starts_at) }}<br>
                    <strong>Адрес:</strong> {{ $event->location }}<br>
                    <strong>Места:</strong> занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }}
                </p>
                <a href="{{ route('events.show', $event->id) }}" class="btn btn-primary btn-sm">Подробнее</a>
            </article>
        @endforeach
    </div>

    {{ $events->links() }}
@endif
@endsection

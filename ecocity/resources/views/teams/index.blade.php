@extends('layouts.app')
@section('title', 'Команды — EcoCity')
@section('meta_description', 'Список волонтёрских команд EcoCity.')

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">Команды</h1>
    @can('create', \App\Models\Team::class)
        <a href="{{ route('teams.create') }}" class="btn btn-primary">Создать команду</a>
    @endcan
</div>

<form method="GET" action="{{ route('teams.index') }}" class="card mb-3">
    <div class="filter-bar">
        <div class="form-group mb-0">
            <label for="search" class="form-label">Поиск по названию</label>
            <input type="text" id="search" name="search" class="form-control" value="{{ $search }}" placeholder="Название команды">
        </div>

        <div class="form-group mb-0">
            <label for="sort" class="form-label">Сортировка</label>
            <select id="sort" name="sort" class="form-control">
                <option value="name" @selected($sort === 'name')>По названию</option>
                <option value="members" @selected($sort === 'members')>По количеству участников</option>
            </select>
        </div>

        <div class="form-group mb-0">
            <label for="dir" class="form-label">Направление</label>
            <select id="dir" name="dir" class="form-control">
                <option value="asc" @selected($dir === 'asc')>По возрастанию</option>
                <option value="desc" @selected($dir === 'desc')>По убыванию</option>
            </select>
        </div>

        <div>
            <label class="checkbox-row">
                <input type="checkbox" name="has_free_slots" value="1" @checked($hasFreeSlots)>
                <span>Есть свободные места</span>
            </label>
            @if(auth()->user()->isAdmin())
                <label class="checkbox-row">
                    <input type="checkbox" name="show_disbanded" value="1" @checked($showDisbanded)>
                    <span>Показать расформированные</span>
                </label>
            @endif
        </div>
    </div>

    <div class="flex-wrap-gap mt-2">
        <button type="submit" class="btn btn-primary btn-sm">Применить</button>
        <a href="{{ route('teams.index') }}" class="btn btn-secondary btn-sm">Сбросить</a>
    </div>
</form>

@if($teams->isEmpty())
    <div class="card">
        <p class="text-muted">Команды по заданным условиям не найдены.</p>
    </div>
@else
    <div class="grid-3">
        @foreach($teams as $team)
            <article class="card">
                <h2 class="mb-1">{{ $team->name }}</h2>
                @if($team->isDisbanded())
                    <span class="badge badge-danger mb-1">Расформирована</span>
                @endif
                <p class="mb-1"><strong>Капитан:</strong> {{ $team->captain?->name ?? '—' }}</p>
                <p class="mb-1"><strong>Участников:</strong> {{ $team->active_members_count }} / {{ $maxTeamSize }}</p>
                <p class="mb-2"><strong>Подтверждённых мероприятий:</strong> {{ $team->confirmed_events_count }}</p>
                <a href="{{ route('teams.show', $team->id) }}" class="btn btn-secondary btn-sm">Подробнее</a>
            </article>
        @endforeach
    </div>

    {{ $teams->links() }}
@endif
@endsection

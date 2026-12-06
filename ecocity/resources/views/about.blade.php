@extends('layouts.app')
@section('title', 'О компании — EcoCity')
@section('meta_description', 'Миссия, принципы, направления деятельности и результаты волонтёрского движения EcoCity.')
@section('canonical', url('/about'))
@section('og_tags')
<meta property="og:title" content="О компании — EcoCity">
<meta property="og:description" content="Направления деятельности и вклад волонтёров EcoCity в чистоту города.">
<meta property="og:image" content="{{ url('/assets/images/about-team.jpg') }}">
<meta property="og:url" content="{{ url('/about') }}">
@endsection

@section('content')
<h1>О компании EcoCity</h1>

<div class="grid-2 mb-3">
    <div class="card">
        <h2>Кто мы</h2>
        <p>EcoCity — организация, объединяющая городских волонтёров для регулярной уборки парков, скверов, улиц и берегов водоёмов, а также озеленения городских территорий.</p>
        <h3>Основные принципы</h3>
        <ul>
            <li><strong>Открытость:</strong> участие доступно каждому жителю в составе команды.</li>
            <li><strong>Безопасность:</strong> каждая акция начинается с инструктажа и выдачи инвентаря.</li>
            <li><strong>Ответственность:</strong> собранные отходы сортируются и передаются на переработку.</li>
            <li><strong>Командная работа:</strong> вместе мы достигаем большего.</li>
        </ul>
    </div>
    <div class="card">
        <img src="/assets/images/about-team.jpg" alt="Команда волонтёров EcoCity" class="event-card-img">
        <h3>Значимость волонтёрского движения</h3>
        <p>Волонтёры — основа EcoCity. Городские службы не всегда успевают охватить все зелёные зоны, а личное участие жителей меняет отношение людей к чистоте вокруг.</p>
    </div>
</div>

<section class="section">
    <h2>Направления экологической деятельности</h2>
    <div class="grid-2">
        @foreach($directions as $direction)
            <div class="card">
                <h3>{{ $direction->name }}</h3>
                <p>{{ $direction->description }}</p>
                <p><strong>Опубликованных мероприятий:</strong> {{ $direction->published_events_count }}</p>
                <a href="{{ route('events.index', ['direction_id' => $direction->id]) }}" class="btn btn-secondary btn-sm">
                    Смотреть мероприятия
                </a>
            </div>
        @endforeach
    </div>
</section>

<x-stats-block :stats="$stats" />
@endsection

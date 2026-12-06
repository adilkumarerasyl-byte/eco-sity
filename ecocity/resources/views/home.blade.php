@extends('layouts.app')
@section('title', 'EcoCity — Сделаем город чище вместе')
@section('meta_description', 'EcoCity объединяет неравнодушных жителей для уборки парков, скверов, улиц и берегов водоёмов.')
@section('canonical', url('/'))
@section('og_tags')
<meta property="og:title" content="EcoCity — Сделаем город чище вместе">
<meta property="og:description" content="EcoCity объединяет неравнодушных жителей для участия в экологических мероприятиях.">
<meta property="og:image" content="{{ url('/assets/images/hero.jpg') }}">
<meta property="og:url" content="{{ url('/') }}">
@endsection

@section('content')
<section class="hero">
    <div>
        <h1>Сделаем наш город чище вместе</h1>
        <p>EcoCity объединяет неравнодушных жителей, которые хотят видеть свой город чистым и зелёным. Присоединяйтесь к уборке парков, скверов и берегов водоёмов в составе команды.</p>
        <div class="flex-wrap-gap mt-2">
            @guest
                <a href="{{ route('volunteer.show') }}" class="btn btn-accent">Стать волонтёром</a>
            @elseif(auth()->user()->isAdmin())
                <a href="{{ route('events.index') }}" class="btn btn-accent">К мероприятиям</a>
            @elseif(!$userTeam)
                <a href="{{ route('teams.index') }}" class="btn btn-accent">Найти команду</a>
            @elseif($nearestTeamEvent)
                <a href="{{ route('events.show', $nearestTeamEvent->id) }}" class="btn btn-accent">Ближайшее мероприятие команды</a>
            @else
                <a href="{{ route('events.index') }}" class="btn btn-accent">Выбрать мероприятие</a>
            @endguest
            <a href="{{ route('events.index') }}" class="btn btn-secondary">Все мероприятия</a>
        </div>
    </div>
    <div>
        <img src="/assets/images/hero.jpg" alt="Волонтёры EcoCity на уборке парка">
    </div>
</section>

<section class="section">
    <div class="section-mint">
        <h2>Наша миссия и цели</h2>
        <p>Мы формируем сообщество людей, которые заботятся о своём городе. Наша миссия — сделать участие в экологических инициативах простым, командным и результативным.</p>
        <div class="grid-2 mt-2">
            <div class="card">
                <h3>Чистые городские пространства</h3>
                <p>Регулярная уборка парков, скверов, дворов и берегов водоёмов от бытового мусора.</p>
            </div>
            <div class="card">
                <h3>Командное участие</h3>
                <p>Развитие волонтёрских команд, совместная работа и поддержка экологической культуры.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <h2>Почему стоит присоединиться</h2>
    <div class="grid-3">
        <div class="card">
            <img src="/assets/icons/leaf.svg" alt="" class="icon-feature">
            <h3>Реальный результат</h3>
            <p>Уже после первой акции вы увидите, как преображается любимый парк или набережная.</p>
        </div>
        <div class="card">
            <img src="/assets/icons/team.svg" alt="" class="icon-feature">
            <h3>Сильная команда</h3>
            <p>Создавайте свою команду или присоединяйтесь к единомышленникам в вашем районе.</p>
        </div>
        <div class="card">
            <img src="/assets/icons/recycle.svg" alt="" class="icon-feature">
            <h3>Всё необходимое на месте</h3>
            <p>Перчатки, мешки, инвентарь и инструктаж по безопасности предоставляются организаторами.</p>
        </div>
    </div>
</section>

<section class="section">
    <div class="flex-wrap-gap mb-2">
        <h2 class="mb-0">Предстоящие мероприятия</h2>
        <a href="{{ route('events.index') }}" class="btn btn-secondary btn-sm">Все мероприятия</a>
    </div>

    @if($upcomingEvents->isEmpty())
        <div class="card">
            <p class="text-muted">В ближайшее время новых мероприятий не запланировано. Загляните позже или посмотрите архив акций.</p>
        </div>
    @else
        <div class="grid-3">
            @foreach($upcomingEvents as $event)
                <article class="card">
                    <img src="{{ $event->thumbUrl() }}" alt="{{ $event->title }}" class="event-card-img">
                    <span class="badge">{{ $event->direction->name }}</span>
                    <h3 class="mt-1">{{ $event->title }}</h3>
                    <p class="text-muted">{{ \Illuminate\Support\Str::limit($event->description, 140) }}</p>
                    <p>
                        <strong>Когда:</strong> {{ \App\Support\DateTimeHelper::formatAlmaty($event->starts_at) }}<br>
                        <strong>Где:</strong> {{ $event->location }}<br>
                        <strong>Места:</strong> занято {{ $event->occupiedSeats() }}, свободно {{ $event->freeSeats() }}
                    </p>
                    <a href="{{ route('events.show', $event->id) }}" class="btn btn-primary btn-sm">Подробнее</a>
                </article>
            @endforeach
        </div>
    @endif
</section>

<x-stats-block :stats="$stats" />

@guest
<section class="section">
    <div class="section-mint">
        <h2>Готовы изменить город к лучшему?</h2>
        <p>Заполните предварительную заявку волонтёра или зарегистрируйтесь на платформе, чтобы вступить в команду.</p>
        <div class="flex-wrap-gap">
            <a href="{{ route('volunteer.show') }}" class="btn btn-primary">Стать волонтёром</a>
            <a href="{{ route('register') }}" class="btn btn-secondary">Зарегистрироваться</a>
        </div>
    </div>
</section>
@endguest
@endsection

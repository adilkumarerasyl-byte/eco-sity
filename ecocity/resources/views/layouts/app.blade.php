<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'EcoCity — Экологические мероприятия')</title>
    <meta name="description" content="@yield('meta_description', 'EcoCity — публичный сайт и платформа волонтёрских экологических мероприятий.')">
    @hasSection('canonical')
        <link rel="canonical" href="@yield('canonical')">
    @endif
    @yield('og_tags')
    <link rel="icon" href="/assets/logo/ecocity-emblem.svg" type="image/svg+xml">
    <link rel="stylesheet" href="/css/app.css">
</head>
<body>
    <a href="#main-content" class="skip-link">Перейти к содержимому</a>

    <header class="site-header">
        <div class="container header-inner">
            <a href="{{ route('home') }}" class="brand-link">
                <img src="/assets/logo/ecocity-emblem.svg" alt="Логотип EcoCity">
                <span>EcoCity</span>
            </a>

            @php
                $navUser = auth()->user();
                $isHome = request()->routeIs('home');
                $isAbout = request()->routeIs('about');
                $isEvents = request()->routeIs('events.*');
                $isVolunteer = request()->routeIs('volunteer.*');
                $isTeams = request()->routeIs('teams.*');
                $isMyTeam = isset($headerUserTeamId) && request()->is("teams/{$headerUserTeamId}*");
                $isNotifications = request()->routeIs('notifications.*');
                $isProfile = request()->routeIs('profile.*');
                $isUsers = request()->routeIs('users.*');
                $isApplications = request()->routeIs('applications.*');
                $isReports = request()->routeIs('reports.*');
                $isAudit = request()->routeIs('audit.*');
                $isLogin = request()->routeIs('login');
                $isRegister = request()->routeIs('register');
            @endphp

            <nav class="desktop-nav" aria-label="Основная навигация">
                <a href="{{ route('home') }}" class="nav-link" @if($isHome) aria-current="page" @endif>Главная</a>
                <a href="{{ route('about') }}" class="nav-link" @if($isAbout) aria-current="page" @endif>О компании</a>
                <a href="{{ route('events.index') }}" class="nav-link" @if($isEvents) aria-current="page" @endif>Мероприятия</a>

                @guest
                    <a href="{{ route('volunteer.show') }}" class="nav-link" @if($isVolunteer) aria-current="page" @endif>Как стать волонтёром</a>
                    <a href="{{ route('login') }}" class="nav-link" @if($isLogin) aria-current="page" @endif>Вход</a>
                    <a href="{{ route('register') }}" class="nav-link" @if($isRegister) aria-current="page" @endif>Регистрация</a>
                @else
                    <a href="{{ route('teams.index') }}" class="nav-link" @if($isTeams && !$isMyTeam) aria-current="page" @endif>Команды</a>

                    @if(!$navUser->isAdmin() && !empty($headerUserTeamId))
                        <a href="{{ route('teams.show', $headerUserTeamId) }}" class="nav-link" @if($isMyTeam) aria-current="page" @endif>Моя команда</a>
                    @endif

                    @if($navUser->isAdmin())
                        <a href="{{ route('users.index') }}" class="nav-link" @if($isUsers) aria-current="page" @endif>Пользователи</a>
                        <a href="{{ route('applications.index') }}" class="nav-link" @if($isApplications) aria-current="page" @endif>
                            Заявки волонтёров
                            @if(($headerPendingApplicationsCount ?? 0) > 0)
                                <span class="nav-badge">{{ $headerPendingApplicationsCount }}</span>
                            @endif
                        </a>
                        <a href="{{ route('reports.index') }}" class="nav-link" @if($isReports) aria-current="page" @endif>Отчёты</a>
                        <a href="{{ route('audit.index') }}" class="nav-link" @if($isAudit) aria-current="page" @endif>Журнал</a>
                    @endif

                    <a href="{{ route('notifications.index') }}" class="nav-link" @if($isNotifications) aria-current="page" @endif>
                        Уведомления
                        @if(($headerUnreadNotificationsCount ?? 0) > 0)
                            <span class="nav-badge">{{ $headerUnreadNotificationsCount }}</span>
                        @endif
                    </a>
                    <a href="{{ route('profile.show') }}" class="nav-link" @if($isProfile) aria-current="page" @endif>Профиль</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="nav-link">Выход</button>
                    </form>
                @endguest
            </nav>

            <details class="mobile-nav">
                <summary>Меню</summary>
                <nav class="mobile-nav-panel" aria-label="Мобильная навигация">
                    <a href="{{ route('home') }}" class="nav-link" @if($isHome) aria-current="page" @endif>Главная</a>
                    <a href="{{ route('about') }}" class="nav-link" @if($isAbout) aria-current="page" @endif>О компании</a>
                    <a href="{{ route('events.index') }}" class="nav-link" @if($isEvents) aria-current="page" @endif>Мероприятия</a>

                    @guest
                        <a href="{{ route('volunteer.show') }}" class="nav-link" @if($isVolunteer) aria-current="page" @endif>Как стать волонтёром</a>
                        <a href="{{ route('login') }}" class="nav-link" @if($isLogin) aria-current="page" @endif>Вход</a>
                        <a href="{{ route('register') }}" class="nav-link" @if($isRegister) aria-current="page" @endif>Регистрация</a>
                    @else
                        <a href="{{ route('teams.index') }}" class="nav-link" @if($isTeams && !$isMyTeam) aria-current="page" @endif>Команды</a>
                        @if(!$navUser->isAdmin() && !empty($headerUserTeamId))
                            <a href="{{ route('teams.show', $headerUserTeamId) }}" class="nav-link" @if($isMyTeam) aria-current="page" @endif>Моя команда</a>
                        @endif
                        @if($navUser->isAdmin())
                            <a href="{{ route('users.index') }}" class="nav-link" @if($isUsers) aria-current="page" @endif>Пользователи</a>
                            <a href="{{ route('applications.index') }}" class="nav-link" @if($isApplications) aria-current="page" @endif>
                                Заявки волонтёров ({{ $headerPendingApplicationsCount ?? 0 }})
                            </a>
                            <a href="{{ route('reports.index') }}" class="nav-link" @if($isReports) aria-current="page" @endif>Отчёты</a>
                            <a href="{{ route('audit.index') }}" class="nav-link" @if($isAudit) aria-current="page" @endif>Журнал</a>
                        @endif
                        <a href="{{ route('notifications.index') }}" class="nav-link" @if($isNotifications) aria-current="page" @endif>
                            Уведомления ({{ $headerUnreadNotificationsCount ?? 0 }})
                        </a>
                        <a href="{{ route('profile.show') }}" class="nav-link" @if($isProfile) aria-current="page" @endif>Профиль</a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="nav-link">Выход</button>
                        </form>
                    @endguest
                </nav>
            </details>
        </div>
    </header>

    <main id="main-content" class="site-main">
        <div class="container">
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if(session('warning'))
                <div class="alert alert-warning" role="status">{{ session('warning') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="footer-grid">
                <div>
                    <img src="/assets/logo/ecocity-logo-white.svg" alt="EcoCity" class="footer-logo">
                    <p>Экологические мероприятия и волонтёрское движение для чистого и зелёного города.</p>
                </div>
                <div>
                    <h3 class="footer-heading">Разделы</h3>
                    <ul class="footer-list">
                        <li><a href="{{ route('home') }}">Главная</a></li>
                        <li><a href="{{ route('about') }}">О компании</a></li>
                        <li><a href="{{ route('events.index') }}">Мероприятия</a></li>
                        <li><a href="{{ route('volunteer.show') }}">Как стать волонтёром</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="footer-heading">Контакты</h3>
                    <p class="footer-line">ул. Кенесары 40, офис 12, г. Астана</p>
                    <p class="footer-line">Телефон: <a href="tel:+77172551234">+7 (7172) 55-12-34</a></p>
                    <p class="footer-line">Email: <a href="mailto:info@ecocity.kz">info@ecocity.kz</a></p>
                    <p class="footer-line">
                        <a href="#instagram">Instagram</a> ·
                        <a href="#telegram">Telegram</a> ·
                        <a href="#youtube">YouTube</a>
                    </p>
                </div>
            </div>
            <div class="footer-bottom">
                <span>© {{ date('Y') }} EcoCity. Все права защищены.</span>
                <span>Чистый город начинается с тебя</span>
            </div>
        </div>
    </footer>
</body>
</html>

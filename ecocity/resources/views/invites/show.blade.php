@extends('layouts.app')
@section('title', 'Приглашение в команду «' . $team->name . '» — EcoCity')

@section('content')
<div class="card auth-card">
    <h1>Приглашение в команду</h1>
    <h2>{{ $team->name }}</h2>
    @if($team->description)
        <p>{!! nl2br(e($team->description)) !!}</p>
    @endif
    <p><strong>Капитан:</strong> {{ $team->captain?->name ?? '—' }}</p>
    <p><strong>Участников:</strong> {{ $membersCount }} / {{ config('ecocity.max_team_size', 10) }}</p>

    @guest
        <p class="text-muted">Войдите или зарегистрируйтесь, чтобы принять приглашение.</p>
        <div class="flex-wrap-gap mt-2">
            <a href="{{ route('login') }}" class="btn btn-primary">Войти</a>
            <a href="{{ route('register') }}" class="btn btn-secondary">Зарегистрироваться</a>
        </div>
    @else
        <form method="POST" action="{{ route('invites.accept', $token) }}" class="mt-2">
            @csrf
            <button type="submit" class="btn btn-primary">Вступить в команду</button>
        </form>
    @endguest
</div>
@endsection

@extends('layouts.app')
@section('title', 'Страница не найдена (404) — EcoCity')
@section('content')
<div class="card auth-card">
    <h1>404 — Страница не найдена</h1>
    <p>{{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Запрашиваемая страница или запись не найдена.' }}</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-2">На главную</a>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Сессия истекла (419) — EcoCity')
@section('content')
<div class="card auth-card">
    <h1>419 — Срок действия страницы истёк</h1>
    <p>Срок действия формы (CSRF-токена) истёк. Обновите страницу и повторите отправку.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-2">На главную</a>
</div>
@endsection

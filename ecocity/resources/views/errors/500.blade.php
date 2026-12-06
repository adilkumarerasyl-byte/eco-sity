@extends('layouts.app')
@section('title', 'Ошибка сервера (500) — EcoCity')
@section('content')
<div class="card auth-card">
    <h1>500 — Внутренняя ошибка сервера</h1>
    <p>Произошла непредвиденная ошибка. Попробуйте обновить страницу позже.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-2">На главную</a>
</div>
@endsection

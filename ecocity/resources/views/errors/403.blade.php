@extends('layouts.app')
@section('title', 'Доступ запрещён (403) — EcoCity')
@section('content')
<div class="card auth-card">
    <h1>403 — Доступ запрещён</h1>
    <p>У вас недостаточно прав для просмотра этой страницы или выполнения данного действия.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-2">На главную</a>
</div>
@endsection

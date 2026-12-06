@extends('layouts.app')
@section('title', 'Слишком много запросов (429) — EcoCity')
@section('content')
<div class="card auth-card">
    <h1>429 — Слишком много запросов</h1>
    <p>Вы превысили допустимую частоту запросов. Пожалуйста, подождите немного и попробуйте снова.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-2">На главную</a>
</div>
@endsection

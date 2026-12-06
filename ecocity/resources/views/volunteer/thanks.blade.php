@extends('layouts.app')
@section('title', 'Заявка отправлена — EcoCity')
@section('meta_description', 'Подтверждение отправки предварительной заявки волонтёра EcoCity.')

@section('content')
<div class="card auth-card">
    <h1>Заявка принята!</h1>
    @if($applicationNumber)
        <p>Ваша предварительная заявка <strong>№{{ $applicationNumber }}</strong> успешно отправлена на рассмотрение администратору.</p>
    @else
        <p>Ваша предварительная заявка успешно отправлена на рассмотрение администратору.</p>
    @endif
    <p class="text-muted">После рассмотрения заявки вы получите письмо на указанную электронную почту.</p>
    <a href="{{ route('home') }}" class="btn btn-primary mt-2">Вернуться на главную</a>
</div>
@endsection

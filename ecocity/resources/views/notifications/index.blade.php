@extends('layouts.app')
@section('title', 'Уведомления — EcoCity')

@section('content')
<div class="flex-wrap-gap mb-2">
    <h1 class="mb-0">Уведомления</h1>
    @if(auth()->user()->unreadNotifications()->exists())
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="btn btn-secondary btn-sm">Отметить все как прочитанные</button>
        </form>
    @endif
</div>

@if($notifications->isEmpty())
    <div class="card">
        <p class="text-muted">У вас пока нет уведомлений.</p>
    </div>
@else
    <div class="grid-2">
        @foreach($notifications as $notification)
            <article class="card {{ $notification->read_at === null ? 'section-mint' : '' }}">
                <div class="flex-wrap-gap mb-1">
                    <strong>{{ $notification->data['title'] ?? 'Уведомление' }}</strong>
                    @if($notification->read_at === null)
                        <span class="badge badge-warning">Новое</span>
                    @else
                        <span class="badge">Прочитано</span>
                    @endif
                </div>
                <p>{{ $notification->data['message'] ?? '' }}</p>
                <p class="text-muted mb-2"><small>{{ \App\Support\DateTimeHelper::formatAlmaty($notification->created_at) }}</small></p>
                <div class="flex-wrap-gap">
                    @if(!empty($notification->data['url']))
                        <a href="{{ $notification->data['url'] }}" class="btn btn-secondary btn-sm">Перейти</a>
                    @endif
                    @if($notification->read_at === null)
                        <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary btn-sm">Прочитано</button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    {{ $notifications->links() }}
@endif
@endsection

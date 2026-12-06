@props(['stats'])

<section class="section">
    <h2>EcoCity в цифрах</h2>
    <div class="grid-4">
        <div class="card stat-card">
            <div class="stat-number">{{ $stats['users_count'] }}</div>
            <div class="stat-label">активных волонтёров</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number">{{ $stats['teams_count'] }}</div>
            <div class="stat-label">действующих команд</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number">{{ $stats['completed_events_count'] }}</div>
            <div class="stat-label">завершённых мероприятий</div>
        </div>
        <div class="card stat-card">
            <div class="stat-number">{{ $stats['attended_volunteers_count'] }}</div>
            <div class="stat-label">участий волонтёров</div>
        </div>
    </div>
</section>

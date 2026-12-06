<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Мероприятие отменено</title></head>
<body>
    <p>Здравствуйте!</p>
    <p>Информируем вас, что мероприятие <strong>«{{ $event->title }}»</strong>, запланированное на {{ \App\Support\DateTimeHelper::formatAlmaty($event->starts_at) }}, было отменено.</p>
    <p><strong>Причина отмены:</strong> {{ $reason }}</p>
    <p>С уважением, команда EcoCity.</p>
</body>
</html>

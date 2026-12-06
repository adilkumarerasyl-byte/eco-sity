<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Заявка отклонена</title></head>
<body>
    <p>Здравствуйте, {{ $application->full_name }}!</p>
    <p>К сожалению, ваша заявка волонтёра №{{ $application->id }} на платформе EcoCity была отклонена.</p>
    <p><strong>Причина:</strong> {{ $reason }}</p>
    <p>С уважением, команда EcoCity.</p>
</body>
</html>

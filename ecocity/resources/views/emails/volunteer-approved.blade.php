<!DOCTYPE html>
<html lang="ru">
<head><meta charset="UTF-8"><title>Заявка одобрена</title></head>
<body>
    <p>Здравствуйте, {{ $user->name }}!</p>
    <p>Ваша предварительная заявка волонтёра на платформе EcoCity одобрена.</p>
    <p>Данные для входа:</p>
    <ul>
        <li><strong>Электронная почта:</strong> {{ $user->email }}</li>
        <li><strong>Временный пароль:</strong> {{ $temporaryPassword }}</li>
    </ul>
    <p>При первом входе система попросит вас сменить временный пароль на постоянный.</p>
    <p>С уважением, команда EcoCity.</p>
</body>
</html>

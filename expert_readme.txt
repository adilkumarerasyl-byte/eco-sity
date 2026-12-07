EcoCity — Публичный сайт и платформа волонтёрских экологических мероприятий
=============================================================================

1. ТРЕБОВАНИЯ К ОКРУЖЕНИЮ
- PHP 8.2 или выше (протестировано на PHP 8.3.30) с расширениями:
  gd, pdo_mysql, mysqli, mbstring, openssl, fileinfo, curl, zip
- Composer 2.x
- MySQL 8.0 (кодировка utf8mb4, сравнение utf8mb4_unicode_ci)
- Git 2.30 или выше

2. ПОШАГОВАЯ УСТАНОВКА И ЗАПУСК
1) Клонировать репозиторий и подключить Git-хуки:
   git config core.hooksPath .githooks

2) Установить зависимости Composer:
   cd ecocity
   composer install

3) Настроить окружение:
   cp .env.example .env
   php artisan key:generate
   В файле .env указать параметры подключения к MySQL 8.0:
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=ecocity
   DB_USERNAME=root
   DB_PASSWORD=

4) Создать базы данных в MySQL 8.0:
   CREATE DATABASE ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

5) Выполнить миграции, сидеры и создать символическую ссылку хранилища:
   php artisan migrate:fresh --seed
   php artisan storage:link

6) Запустить веб-сервер разработки:
   php artisan serve

7) Запустить планировщик (закрытие регистраций каждую минуту):
   php artisan schedule:work
   (либо ручной запуск команды: php artisan events:close-registrations)

8) Запустить обработчик очереди (отправка писем об отмене мероприятий):
   php artisan queue:work database

9) Запуск автоматических тестов (на отдельной базе ecocity_test):
   php artisan test

10) Нагрузочное тестирование (опционально):
   php artisan db:seed --class=LoadTestSeeder

11) Тестирование маршрутов через Bruno:
   Открыть папку bruno/ в приложении Bruno (Open Collection), выбрать окружение
   "Local OSPanel" (http://ecocity.local) или "Artisan Serve" (http://127.0.0.1:8000).
   Дамп базы данных и ER-диаграмма находятся в папке db/ (db/ecocity.sql, db/er-diagram.png).

3. УЧЁТНЫЕ ДАННЫЕ ДЕМОНСТРАЦИОННЫХ ПОЛЬЗОВАТЕЛЕЙ
- Администратор 1: admin@ecocity.wsk / adminpass
- Администратор 2: admin2@ecocity.wsk / adminpass2
- Пользователи: user01@ecocity.wsk ... user29@ecocity.wsk / userpass1
  * user01 — капитан команды «Зелёный патруль»
  * user06 — капитан команды «Чистый берег»
  * user13 — капитан команды «Эко-десант»
  * user21 — капитан команды «Листопад»
  * user24 — капитан команды «Городские садовники»
  * user26 — капитан команды «Одиночка» (1 участник)
  * user27, user28, user29 — без команды
- Заблокированный пользователь: user30@ecocity.wsk / userpass1
- Приглашения команды «Чистый берег»:
  * Активное: /invite/TESTINVITE0000000000000000000000000000001
  * Просроченное: /invite/TESTINVITE0000000000000000000000000000002

4. СПИСОК МАРШРУТОВ (REST)
Публичные:
- GET  /                                 Главная страница
- GET  /about                            О компании
- GET  /volunteer                        Инструкция и заявка волонтёра
- POST /volunteer                        Отправка заявки волонтёра
- GET  /volunteer/thanks                 Подтверждение отправки заявки
- GET  /events                           Список мероприятий
- GET  /events/{event}                   Карточка мероприятия
- GET  /invite/{token}                   Просмотр приглашения в команду
- GET  /sitemap.xml                      Карта сайта XML
- GET  /robots.txt                       Правила индексации

Аутентификация и профиль:
- GET  /login, POST /login               Вход
- GET  /register, POST /register         Регистрация
- POST /logout                           Выход (GET -> 405)
- GET  /profile, PUT /profile            Профиль и обновление данных
- GET  /profile/password, PUT /profile/password  Смена пароля

Команды, приглашения и регистрации:
- GET  /teams                            Список команд
- GET  /teams/new, POST /teams           Создание команды
- GET  /teams/{team}                     Страница команды
- GET  /teams/{team}/edit, PUT /teams/{team}  Редактирование команды
- POST /teams/{team}/leave               Выход / расформирование
- POST /teams/{team}/kick/{member}       Исключение участника
- POST /teams/{team}/transfer-captaincy  Передача прав капитана
- POST /teams/{team}/apply               Подача заявки на вступление
- POST /join-requests/{joinRequest}/withdraw  Отзыв заявки
- POST /join-requests/{joinRequest}/approve   Одобрение заявки
- POST /join-requests/{joinRequest}/reject    Отклонение заявки
- POST /teams/{team}/invitations         Создание приглашения
- POST /invitations/{invitation}/revoke  Отзыв приглашения
- POST /invite/{token}/accept            Принятие приглашения
- POST /events/{event}/register          Регистрация команды на мероприятие
- POST /events/{event}/waitlist          Постановка команды в лист ожидания
- POST /events/{event}/cancel-registration Отмена регистрации команды

Уведомления:
- GET  /notifications                    Список уведомлений
- POST /notifications/{id}/read          Отметка одного уведомления прочитанным
- POST /notifications/read-all           Отметка всех уведомлений прочитанными

Административные (роль admin):
- GET  /events/new, POST /events         Создание мероприятия
- GET  /events/{event}/edit, PUT /events/{event}  Редактирование мероприятия
- DELETE /events/{event}                 Удаление черновика
- POST /events/{event}/status            Смена статуса мероприятия
- POST /events/{event}/registrations/{registration}/exclude  Исключение команды
- POST /events/{event}/attendance        Сохранение отметок присутствия
- GET  /users, GET /users/export.csv     Пользователи и экспорт CSV
- POST /users/{user}/block, /unblock     Блокировка/разблокировка
- GET  /applications                     Заявки волонтёров
- POST /applications/{application}/approve, /reject  Рассмотрение заявок
- GET  /reports                          Сводные отчёты и Топ-10
- GET  /reports/events/{event}           Отчёт по мероприятию
- GET  /reports/events/{event}.csv       Экспорт отчёта мероприятия в CSV
- GET  /audit                            Журнал аудита

5. ИЗВЕСТНЫЕ ОГРАНИЧЕНИЯ
- Почта настроена на драйвер MAIL_MAILER=log (письма записываются в storage/logs/laravel.log).
- Для отправки писем об отмене мероприятия должен быть запущен обработчик очереди queue:work database.

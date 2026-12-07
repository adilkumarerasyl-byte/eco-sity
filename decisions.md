# Архитектурные решения (decisions.md)

## 1. Атомарность регистрации команд и отсутствие превышения лимита
- Все операции регистрации (`EventRegistrationService::registerTeam`), постановки в лист ожидания (`joinWaitlist`), отмены (`cancelRegistration`), исключения (`excludeTeamByAdmin`) и изменения состава команды (`TeamMembershipService`) выполняются внутри `DB::transaction()`.
- Перед проверкой свободных мест запись мероприятия блокируется пессимистической блокировкой `SELECT ... FOR UPDATE` (`Event::where('id', ...)->lockForUpdate()->firstOrFail()`).
- Это сериализует конкурирующие транзакции на одно мероприятие и гарантирует, что сумма `team_size` подтверждённых регистраций никогда не превысит `max_participants` даже при параллельных запросах.

## 2. Ограничения уникальности, не поддерживаемые MySQL напрямую
MySQL 8.0 не поддерживает частичные уникальные индексы (`CREATE UNIQUE INDEX ... WHERE ...`). Вместо них использованы `VIRTUAL` генерируемые столбцы с обычным `UNIQUE`-индексом (в MySQL `UNIQUE` допускает произвольное количество `NULL`):
- `teams.active_normalized_name`: `CASE WHEN disbanded_at IS NULL THEN LOWER(REGEXP_REPLACE(TRIM(name), '[[:space:]]+', ' ')) ELSE NULL END` — гарантирует уникальность названия без учёта регистра и повторяющихся пробелов только среди нерасформированных команд.
- `team_members.active_user_id`: `CASE WHEN left_at IS NULL THEN user_id ELSE NULL END` — гарантирует, что пользователь состоит не более чем в одной активной команде.
- `team_members.active_captain_team_id`: `CASE WHEN left_at IS NULL AND is_captain = 1 THEN team_id ELSE NULL END` — гарантирует не более одного активного капитана в команде.
- `event_registrations.active_pair`: `CASE WHEN status IN ('confirmed', 'waitlisted') THEN CONCAT(event_id, ':', team_id) ELSE NULL END` — гарантирует не более одной действующей регистрации команды на мероприятие.
- Использование `VIRTUAL` вместо `STORED` выбрано из-за ограничения MySQL 8.0 (ошибка 1215), запрещающего `STORED`-столбцы поверх столбцов с внешними ключами `ON DELETE CASCADE`.

## 3. Выбранные правила ON DELETE / ON UPDATE
- `directions -> events` и `directions -> volunteer_applications`: `ON DELETE RESTRICT` — направление нельзя удалить, пока к нему привязаны мероприятия или заявки.
- `users -> teams.captain_id`, `reviewed_by`, `changed_by`, `marked_by`, `audit_logs.user_id`: `ON DELETE SET NULL` — при гипотетическом удалении пользователя история аудита, статусов и заявок сохраняется.
- `teams -> team_members`, `team_join_requests`, `team_invitations`, `events -> event_status_histories`, `event_registrations -> event_registration_members`: `ON DELETE CASCADE` — дочерние записи не имеют смысла без родительской сущности.
- Для всех внешних ключей установлено `ON UPDATE CASCADE`.

## 4. Денормализация и согласованность
- В таблице `event_registrations` хранится поле `team_size` (число участников на момент подтверждения/ожидания). Оно позволяет вычислять занятые места агрегацией `SUM(team_size)` без лишнего join к `event_registration_members` на страницах списков.
- Согласованность гарантируется тем, что при открытой регистрации любое изменение состава команды в `TeamMembershipService` в той же транзакции обновляет `team_size` и `event_registration_members`, а при закрытии регистрации снимок фиксируется.

## 5. Обработка листа ожидания (FIFO)
- Лист ожидания сортируется по `(waitlisted_at ASC, id ASC)`.
- При освобождении мест (`cancelRegistration`, `excludeTeamByAdmin`, выход/исключение участника, увеличение `max_participants`) в той же транзакции вызывается `WaitlistService::processForLockedEvent()`.
- Алгоритм просматривает команды по очереди: если команда не расформирована, соответствует `min_team_size`, помещается в оставшиеся `freeSeats` и не имеет пересечений по времени с другими мероприятиями, она переводится в `Confirmed` с созданием снимка и отправкой уведомлений. Неподходящие команды сохраняют свою позицию в очереди.

## 6. Оптимистическая блокировка и обработка изображений
- Форма редактирования мероприятия передаёт скрытое поле `version`. При сохранении проверяется совпадение с `events.version` под `lockForUpdate()`. При расхождении изменения отклоняются с сообщением из Приложения Б.
- Изображения обрабатываются только расширением `GD` (`EventImageService`): проверяется фактический MIME через `finfo`, выполняется обрезка по центру до 16:9 и сохранение в WebP (`400x225` и `1200x675`).

## 8. Коллекция Bruno и конфигурация тестовой БД
- Коллекция HTTP-запросов для ручной проверки всех маршрутов хранится в каталоге `bruno/` (формат Bruno v1) с двумя окружениями (`Local OSPanel` и `Artisan Serve`) и общим post-response скриптом в `bruno/collection.bru`, автоматически обновляющим `csrf_token` из `XSRF-TOKEN` / `_token`.
- В `ecocity/phpunit.xml` убрано жёсткое переопределение `DB_HOST=127.0.0.1`, чтобы тесты использовали хост MySQL из `.env` (например, `127.0.1.31` в OSPanel 6), при этом имя БД `ecocity_test` остаётся жёстко зафиксированным.

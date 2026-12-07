# База данных EcoCity (`db/`)

В каталоге находятся:
- `ecocity.sql` — актуальный дамп структуры и демонстрационных данных базы `ecocity` (MySQL 8.0, `utf8mb4_unicode_ci`).
- `er-diagram.png` — ER-диаграмма таблиц и связей проекта.

## Создание баз данных
```sql
CREATE DATABASE IF NOT EXISTS ecocity CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS ecocity_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## Импорт дампа
```bash
mysql -h 127.0.1.31 -u root ecocity < db/ecocity.sql
```

## Повторный экспорт дампа
```bash
mysqldump -h 127.0.1.31 -u root --default-character-set=utf8mb4 --routines --triggers --single-transaction --result-file=db/ecocity.sql ecocity
```

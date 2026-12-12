# Полка

Аналитический SaaS для селлеров Ozon, Wildberries и будущих маркетплейсов.

Стек: **Laravel 13.45**, **Filament 5.12**, **Livewire 4.4**, **PHP 8.4**, **PostgreSQL 18**, **Redis 8**, **Tailwind 4**, **Docker**.

## Быстрый старт

```bash
make init
```

Или вручную:

```bash
cp .env.example .env
docker compose up -d --build
```

Приложение поднимется на `http://localhost:8080`:

| Раздел | URL |
|---|---|
| Лендинг | `http://localhost:8080` |
| Кабинет селлера | `http://localhost:8080/seller/0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f` |
| Админка | `http://localhost:8080/admin` |
| Демо-кабинет | `http://localhost:8080/demo` |
| Регистрация | `http://localhost:8080/register` |

### Тестовые учётки

| Роль | Email | Пароль |
|---|---|---|
| Super admin | `admin@polka.test` | `ChangeMe!2026` |
| Владелец демо | `owner@polka.test` | `ChangeMe!2026` |
| Аналитик | `analyst@polka.test` | `ChangeMe!2026` |
| Бухгалтер | `accountant@polka.test` | `ChangeMe!2026` |
| Демо-гость | `demo@polka.test` | `ChangeMe!2026` |

## Что реализовано

- Две панели Filament 5: `/seller/{public_id}` и `/admin`.
- Мультитенантность: `Seller` — тенант, `public_id` (UUIDv7) в URL, `seller_id` во всех тенантных таблицах, `TenantContext` + global scope.
- Один ИНН = один кабинет: ИНН шифруется, уникальность через blind index `inn_hash`, в UI только last4.
- Seller Dashboard: KPI, график выручки/прибыли, «Требует внимания», топ-товары, структура выручки, фильтры периода/маркетплейса.
- Read-only разделы: товары, заказы, остатки, финансы.
- Админка: селлеры, пользователи, тарифы (read-only), имперсонация, журнал имперсонаций, системные счётчики.
- Лендинг, регистрация, демо-режим, light/dark темы.
- Docker: app, nginx, PostgreSQL 18, Redis 8, queue (Horizon), scheduler.
- Тесты изоляции тенантов, регистрации, ИНН и денег.

## Полезные команды

```bash
make test     # PHPUnit
make lint     # Pint
make fresh    # пересоздать БД и демо-данные
make logs     # логи app
make shell    # shell в контейнере
```

## Документы

- [План разработки](docs/PLAN.md)

## Демо-данные

Сидер создаёт 3 селлера, 1 248 SKU, ~10 700 заказов за 90 дней, остатки, финансы, алерты и 3 журнала имперсонации. Демо-тенант: «ИП Смирнов», `public_id = 0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f`.

> Пароли в `.env.example` — только для локального демо. Для production задайте `DEMO_*_PASSWORD`, `INN_HASH_KEY`, `APP_KEY` через секреты.

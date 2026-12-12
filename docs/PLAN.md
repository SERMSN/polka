# «Полка» — план разработки аналитического SaaS для селлеров Ozon, Wildberries и других маркетплейсов

**Версия документа:** 2.0  
**Дата:** 2 декабря 2026  
**Статус:** план до начала кодинга; учтены уточнения от 02.12.2026  
**Референс:** `seller-analytics/` (6 HTML-макетов и 6 PNG-скриншотов)  
**Целевой стек:** Laravel 13.x + FilamentPHP 5.x + Livewire 4 + PostgreSQL + Redis + Docker

---

## Содержание

1. [Резюме решения](#1-резюме-решения)
2. [Что взято из референса](#2-что-взято-из-референса)
3. [План разработки по этапам](#3-план-разработки-по-этапам)
4. [Структура приложения](#4-структура-приложения)
5. [Технологии и точные версии](#5-технологии-и-точные-версии)
6. [Дизайн и стилизация](#6-дизайн-и-стилизация)
7. [Схема базы данных](#7-схема-базы-данных)
8. [Мультитенантность и безопасность](#8-мультитенантность-и-безопасность)
9. [Экраны и макеты](#9-экраны-и-макеты)
10. [Docker и запуск одной командой](#10-docker-и-запуск-одной-командой)
11. [Тестовые данные и сидеры](#11-тестовые-данные-и-сидеры)
12. [Заглушки интеграций маркетплейсов](#12-заглушки-интеграций-маркетплейсов)
13. [Тестирование и Definition of Done](#13-тестирование-и-definition-of-done)
14. [Риски и меры](#14-риски-и-меры)
15. [Открытые вопросы](#15-открытые-вопросы)
16. [Следующий шаг](#16-следующий-шаг)

---

## 1. Резюме решения

Строим **модульный монолит** на Laravel 13 с двумя панелями **Filament 5**:

- **Seller Panel** — `/seller/{seller:public_id}`. Закрытый кабинет селлера: дашборд, аналитика, товары, заказы, остатки, реклама, цены, отзывы, финансы, юнит-экономика, отчёты, настройки.
- **Admin Panel** — `/admin`. Панель администратора сайта: пользователи, селлеры, тарифы, подписки, состояние синхронизаций, системная статистика, аудит, имперсонация.
- **Публичный сайт** — `/`. Лендинг по референсу, регистрация, демо-кабинет, тарифы, юридические страницы.

Ключевые архитектурные решения (с учётом уточнений от 02.12.2026):

| Решение | Обоснование |
|---|---|
| **Tenant = кабинет селлера, 1 ИНН = 1 кабинет** | Один юридический субъект (ИП/ООО) — один tenant. Внутри — несколько магазинов Ozon, WB и других маркетплейсов. |
| **В URL только `public_id` (UUIDv7), без ИНН, названия и последовательного ID** | `/seller/0192f3a4-...` вместо `/seller/ip-smirnov`. GUID не является персональными данными и не даёт перебирать клиентов. |
| **ИНН храним зашифрованным + blind index `inn_hash`** | Уникальность «один ИНН — один кабинет» без хранения открытого ИНН в индексах. В UI — маска, полный ИНН виден только владельцу в настройках. |
| **Магазины — `marketplace_accounts`, маркетплейсы — справочник `marketplaces`** | Ozon и WB уже сейчас; Яндекс.Маркет, Megamarket и другие добавляются строкой в справочник + драйвером, без изменения схемы. |
| **Filament 5 + Livewire 4** | Актуальная ветка Filament; требует Livewire 4.0+, Tailwind 4.1+, PHP 8.2+. Мы используем PHP 8.4 и Laravel 13.45. |
| **Tenant-ключ — `seller_id`** во всех тенантских таблицах | Однозначно, коротко, удобно для составных индексов. В Filament — `ownershipRelationship: 'seller'`. |
| **Filament multi-tenancy + собственный global scope** | Filament scoped-запросы — первый слой; `TenantContext` + `SellerScope` — второй слой для виджетов, relation manager’ов, очередей и запросов вне ресурсов. |
| **PostgreSQL 18** | JSONB, partial unique indexes, window functions, `timestamptz`, BRIN, триграммы для поиска по SKU. |
| **Деньги — целые копейки (`bigint`)** | Никаких float. Форматирование — через value object `Money`, не в Blade. |
| **API-интеграции — через контракты и fake-драйвер** | Сейчас `FakeMarketplaceClient` и сидеры; позже реальные клиенты без переписывания домена. |
| **P0 — сначала минимальный рабочий продукт** | Дашборд, товары, заказы, остатки, финансы, лендинг, демо, dark mode, имперсонация. Реклама/отзывы/цены/юнит-экономика — P1. |
| **Тарифы — 3 плана, seed в P0, CRUD в админке — P1** | На лендинге и при регистрации тарифы уже есть; редактирование из админки делаем следующим этапом. |
| **Dark mode и имперсонация — в первой итерации** | Тёмная тема обеих панелей и калькулятора; имперсонация только для `super_admin`, read-only по умолчанию, с аудитом. |

Что **не** делаем в P0:

- реальные запросы к Ozon/WB и webhooks;
- платежи и биллинг-провайдер (только модели, тарифы, trial и ручное управление в админке);
- публичный API для клиентов;
- мобильное приложение;
- ML-прогнозы (только детерминированный forecast по средним продажам);
- 1С-обмен (оставляем точку расширения в отчётах);
- полноценный CRUD тарифов в админке (P1);
- остальные маркетплейсы, кроме Ozon/WB (P2, но схема готова).

---

## 2. Что взято из референса

### 2.1. Файлы референса

| Файл | Что показывает | Как используем |
|---|---|---|
| `01-hero.html` / `01-hero.png` | Лендинг: nav, hero, dashboard-preview, trust strip | 1:1 переносим композицию, типографику, отступы, CTA |
| `02-features.html` / `02-features.png` | 8 блоков возможностей + «Как это работает» | 1:1 структура, адаптируем под наши модули |
| `03-dashboard.html` / `03-dashboard.png` | Кабинет селлера: sidebar, topbar, KPI, графики, таблица, donut | Главный экран Seller Panel, маппинг на Filament-компоненты |
| `04-unit.html` / `04-unit.png` | Юнит-экономика товара: waterfall, структура цены, сценарии | Страница `UnitEconomics` + сервис расчёта |
| `05-unit-calculator.html` / `05-unit-calculator.png` | Публичный интерактивный калькулятор | Лендинг-блок «Юнит-экономика» + Livewire-компонент |
| `06-unit-dark.html` / `06-unit-dark.png` | Тёмная тема калькулятора | Основа для dark mode (P0) |

### 2.2. Дизайн-токены (из `styles.css`)

| Токен | Значение | Применение |
|---|---|---|
| `--paper` | `#F6F5F2` | Фон лендинга, общий фон кабинета |
| `--card` | `#FFFFFF` | Карточки, панели, инпуты |
| `--line` | `#E7E4DD` | Границы карточек и таблиц |
| `--line-soft` | `#F0EDE7` | Внутренние разделители |
| `--ink` | `#14161A` | Основной текст, чёрные CTA |
| `--ink2` | `#3C414A` | Вторичный текст |
| `--muted` | `#7C818A` | Подписи, метаданные |
| `--faint` | `#A6AAB1` | Оси графиков, placeholder’ы |
| `--indigo` | `#4F46E5` | Primary, выручка, ссылки, активный пункт меню |
| `--indigo-soft` | `#EEECFD` | Фон primary-бейджей, промо-блоков |
| `--green` | `#0E9F6A` | Прибыль, положительные дельты, success |
| `--green-soft` | `#E6F6EF` | Фон success-бейджей |
| `--amber` | `#D88400` | Предупреждения, средняя маржа |
| `--amber-soft` | `#FDF3E2` | Фон warning-бейджей |
| `--red` | `#D9453D` | Отрицательные дельты, критичные алерты |
| `--red-soft` | `#FDECEB` | Фон danger-бейджей |
| `--ozon` | `#005BFF` | Бренд Ozon |
| `--wb` | `#C2189C` | Бренд Wildberries |
| `--r` | `20px` | Радиус крупных карточек |
| `--shadow-s` | `0 1px 2px rgba(18,20,26,.05)` | Карточки KPI и таблицы |
| `--shadow-m` | `0 1px 2px … , 0 10px 24px -14px …` | Плавающие панели |
| `--shadow-l` | `0 2px 4px … , 0 26px 60px -28px …` | Hero-мокап, модальные окна |

**Типографика:**

- `Inter` — интерфейс, таблицы, текст.
- `InterDisplay` (600/700) — заголовки H1/H2.
- Hero H1: 63 px, line-height 1.04, letter-spacing −0.042em.
- H2 секций: 44 px, line-height 1.1, letter-spacing −0.038em.
- Заголовок страницы кабинета: 25 px, 700, −0.03em.
- Body/lede: 17.5 px, line-height 1.55.
- UI/таблицы: 12.3–13.5 px.
- Eyebrow: 11.5 px, uppercase, letter-spacing 0.14em, `--faint`.

Шрифты **самохостим** из `seller-analytics/fonts/web/*.woff2` (лицензия Inter — SIL OFL, файл `LICENSE.txt` в референсе). Не тянем Google Fonts: приватность, скорость, отсутствие внешней зависимости.

### 2.3. Чего в референсе нет

Референс покрывает лендинг, features, дашборд, юнит-экономику и калькулятор. Для полноценного продукта нужно дорисовать в том же языке:

- тарифы (3 карточки + переключатель месяц/год);
- FAQ-аккордеон;
- футер с юридическими ссылками;
- экраны входа/регистрации;
- таблицы товаров, заказов, остатков, рекламы, отзывов, финансов;
- админ-панель;
- пустые состояния, загрузочные skeleton’ы, ошибки, мобильные состояния.

Их проектируем на тех же токенах, не вводим новый визуальный язык.

---

## 3. План разработки по этапам

Оценка — для одного senior-разработчика, без учёта согласований и контента. Буфер 20% заложен отдельно.

- **P0 до демонстрации:** ~27–33 рабочих дня.
- **P1 после P0:** ~17–20 рабочих дней.

### 3.1. P0 — минимальный рабочий продукт

| # | Этап | Длительность | Результат | Критерий приёмки |
|---|---|---|---|---|
| 0 | **Дизайн-согласование** | 0.5 дня | Утверждены токены, dark/light, структура панелей, схема БД, тарифы | Нет открытых вопросов из §15, влияющих на код |
| 1 | **Фундамент** | 2.5 дня | Laravel 13, Filament 5, Livewire 4, Docker, две панели, auth, tenant-скелет с UUID, CI | `make init` поднимает проект; `/seller/{uuid}` и `/admin` открываются; тесты и линтеры в CI |
| 2 | **Домен и данные** | 4 дня | Миграции, модели, фабрики, сидеры, политики, tenant scope, ИНН + `public_id`, справочник маркетплейсов, базовый fake-драйвер | Схема из §7 создана; сидер даёт согласованные данные; тесты изоляции и уникальности ИНН зелёные |
| 3 | **Seller Dashboard MVP** | 3.5 дня | Фильтры периода/маркетплейса, 4 KPI, график выручки/прибыли, «Требует внимания», топ-товары, структура выручки | Экран соответствует `03-dashboard.png`; данные только текущего тенанта; < 500 мс на прогретом кэше |
| 4 | **P0-разделы селлера** | 5 дней | Товары, заказы, остатки, финансы: таблицы, фильтры, карточки, пустые состояния | Каждый раздел читает/фильтрует данные и открывает карточку; права по ролям; no N+1; экспорт — P1 |
| 5 | **Лендинг, регистрация, демо, тарифы** | 3.5 дня | Публичный сайт, 3 тарифа, FAQ, регистрация по ИНН, demo-login, legal-заглушки | Лендинг соответствует `01-hero.png`/`02-features.png`; регистрация создаёт tenant + trial; демо read-only |
| 6 | **Admin minimal + имперсонация** | 3 дня | Sellers/Users, карточка селлера, вход в кабинет, системные счётчики, read-only impersonation с аудитом | `super_admin` входит в кабинет селлера, видит баннер, выходит обратно; все действия в `impersonation_logs` |
| 7 | **Dark mode + design QA** | 2 дня | Тёмные токены, обе панели, лендинг, калькулятор; проверка контраста и таблиц | Переключение темы сохраняется; контраст ≥ 4.5:1; скриншоты light/dark сверены |
| 8 | **Hardening и QA** | 3 дня | Тесты, Larastan, Pint, аудит безопасности, производительность, Docker prod | Чек-лист §13 выполнен; нет critical/high уязвимостей; сборка воспроизводима |

**Итого P0:** ~27 дней + 20% буфер = **27–33 рабочих дня**.

### 3.2. P1 — после первого демо

| # | Этап | Длительность | Результат |
|---|---|---|---|
| 9 | **Юнит-экономика и сценарии** | 3 дня | Waterfall, структура цены, «что если», пересчёт при изменении цены/ДРР |
| 10 | **Реклама, цены, отзывы** | 5 дней | Кампании/ДРР, история цен и конкуренты, отзывы/вопросы и ответы |
| 11 | **Admin full** | 4 дня | CRUD тарифов, подписки, магазины, sync runs, audit log, system health |
| 12 | **Экспорт, команда, приглашения** | 3 дня | CSV/XLSX, роли в команде, приглашения, flow «ИНН уже занят» |
| 13 | **Sync-заглушки** | 2 дня | Sync jobs, mapping, скелеты Ozon/WB, webhook-точки; базовый fake-клиент уже в P0 |

**Итого P1:** ~17 дней + 20% = **17–20 рабочих дней**.

### 3.3. P2 — после релиза

- «Карточки и SEO»: индекс готовности, ключевые запросы, подсказки.
- Конструктор отчётов и scheduled reports.
- Laravel Pulse / внешний APM.
- PostgreSQL RLS как третий слой изоляции.
- Партиционирование `orders`/`finance_transactions`.
- Платёжный провайдер и автобиллинг.
- Webhooks Ozon/WB и двусторонняя запись.
- Драйверы Яндекс.Маркет, Megamarket и др.
- Расширенный прогноз спроса.

### 3.4. Что показываем на демо в конце P0

Сценарий: лендинг → «Демо-кабинет» → кабинет с GUID в URL → дашборд с KPI → товары → «Термокружка 500 мл» → остатки → финансы → переключение dark mode → выход → `/admin` → имперсонация владельца демо-кабинета → баннер «Вы смотрите глазами селлера» → выход обратно в админку.

---

## 4. Структура приложения

### 4.1. Панели

| Панель | URL | Tenant | Доступ | Назначение |
|---|---|---|---|---|
| `seller` | `/seller/{seller:public_id}` | `App\Models\Seller` | Пользователь с активным членством в селлере | Кабинет селлера; в URL — только UUIDv7 |
| `admin` | `/admin` | нет | Роль `super_admin`, `support`, `finance`, `analyst` | Управление платформой |
| public | `/` | нет | Все | Лендинг, регистрация, демо, legal |

Обе панели используют один guard `web` и одну таблицу `users`. Разделение — через `canAccessPanel()` и политики. Пользователь может иметь доступ к обеим панелям (например, основатель сервиса и он же селлер).

Один `Seller` = один ИНН. URL кабинета — `/seller/{public_id}` (UUIDv7), без ИНН, названия и внутреннего ID.

```mermaid
flowchart LR
    P[Публичный сайт /] --> R[Регистрация]
    R --> S[Seller Panel /seller/{uuid}]
    L[Вход] --> S
    L --> A[Admin Panel /admin]
    S --> T[Tenant: Seller]
    T --> M1[Marketplace account Ozon]
    T --> M2[Marketplace account WB]
    T --> M3[Marketplace account ...]
    T --> D[Products / Orders / Stocks / Finance]
    A --> ALL[Все селлеры, тарифы, подписки, sync]
    A --> IMP[Имперсонация + аудит]
```

### 4.2. Навигация Seller Panel

Группировка повторяет референс: основные разделы сверху, «Инструменты» — ниже.

| Раздел | Класс Filament | Тип | Приоритет | Что внутри |
|---|---|---|---|---|
| **Обзор** | `App\Filament\Seller\Pages\Dashboard` | custom page | P0 | KPI, график, алерты, топ-товары, donut |
| **Товары** | `ProductResource` | resource | P0 | Список SKU, фильтры, карточка, себестоимость, маржа, остаток |
| **Реклама** | `AdCampaignResource` | resource | P1 | Кампании, расход, ДРР, CTR, CPC, CPM |
| **Остатки** | `StockResource` | resource | P0 | Остатки по складам, дни запаса, низкий остаток, поставки |
| **Цены** | `PriceHistoryPage` + `CompetitorResource` | page/resource | P1 | История цен, конкуренты, позиции |
| **Отзывы** | `ReviewResource` | resource | P1 | Отзывы, тональность, ответы, рейтинг |
| **Финансы** | `FinanceTransactionResource` | resource | P0 | Начисления, выплаты, P&L, сверка |
| **Карточки** | `ProductCardPage` | custom page | P2 | Индекс готовности, ключевые запросы, подсказки |
| **Отчёты** | `ReportExportResource` | resource | P1 | Очередь выгрузок, история, повторная генерация |
| **Настройки** | `ManageSellerSettings` | custom page | P0 | Профиль тенанта, магазины; команда и подписка — P1 |

Навигационные бейджи:

- «Отзывы» — количество неотвеченных отзывов текущего тенанта.
- «Остатки» — количество SKU с запасом < 7 дней.
- Бейджи считаются через `getNavigationBadge()` с явным `seller_id` и кэшем на 60 секунд.

Промо-блок «Попробуйте “Сценарии”» из референса — через `PanelsRenderHook::SIDEBAR_FOOTER` или кастомный tenant menu item. В P0 блок скрыт; в P1 ведёт на юнит-экономику выбранного товара.

### 4.3. Навигация Admin Panel

| Раздел | Класс | Приоритет | Что внутри |
|---|---|---|---|
| **Дашборд** | `AdminDashboard` | P0 (minimal) | Sellers, trial→paid, счётчики, последние регистрации; MRR/sync health — P1 |
| **Селлеры** | `SellerResource` | P0 | Карточка тенанта, ИНН (маска), план, статус, магазины, SKU, выручка; suspend — P1 |
| **Пользователи** | `UserResource` | P0 | Все пользователи, членства, роли, last login, 2FA; действие «Войти как» |
| **Имперсонация** | `ImpersonationLogResource` | P0 | Кто, кого, когда, read-only, IP/UA, длительность |
| **Тарифы** | `PlanResource` | P0 read-only / P1 CRUD | Лимиты, цены, features; редактирование — P1 |
| **Подписки** | `SubscriptionResource` | P1 | Статусы, продление trial, смена плана вручную |
| **Магазины** | `MarketplaceAccountResource` | P1 | Health, last sync, test connection (без секретов) |
| **Синхронизации** | `SyncRunResource` | P1 | История, длительность, ошибки, retry |
| **Аудит** | `AuditLogResource` | P1 | Кто, что, когда, из какого тенанта |
| **Система** | `SystemHealthPage` | P1 | БД, Redis, очередь, Horizon, диск, версия |
| **Настройки** | `PlatformSettingsPage` | P2 | Feature flags, demo reset, mail test |

### 4.4. Виджеты Seller Panel

| Виджет | Базовый класс | Данные | Фильтры | Кэш | Блок референса |
|---|---|---|---|---|---|
| `KpiOverviewWidget` | `StatsOverviewWidget` | `dashboard_metrics` / `daily_seller_metrics` | period, marketplace | 5 мин | 4 KPI-карточки |
| `RevenueProfitChartWidget` | `ChartWidget` (`line`) | `daily_seller_metrics` | period, marketplace | 5 мин | «Выручка и чистая прибыль» |
| `NeedsAttentionWidget` | `Widget` (custom view) | `alerts` | — | 1 мин | «Требует внимания» |
| `TopProductsTableWidget` | `TableWidget` | `daily_product_metrics` | period, marketplace | 5 мин | «Топ товаров по выручке» |
| `RevenueStructureChartWidget` | `ChartWidget` (`doughnut`) | `daily_product_metrics` + categories | period, marketplace | 10 мин | «Структура выручки» |
| `MarketplaceShareWidget` | `ChartWidget` (`doughnut`) | `daily_account_metrics` | period | 10 мин | P2, доля Ozon/WB |
| `UnitEconomicsSummaryWidget` | `Widget` | `UnitEconomicsService` | product | — | Карточка на странице товара |
| `StockForecastWidget` | `TableWidget` | `stocks` | warehouse, risk | 1 мин | Страница остатков |

**Важно:** у `StatsOverviewWidget` по умолчанию polling 5 секунд. Для тяжёлых KPI отключаем (`$pollingInterval = null`) и обновляем по смене фильтра/вручную. Иначе дашборд будет постоянно бить в БД.

Фильтры дашборда — через `HasFiltersForm` на кастомной `Dashboard` и `InteractsWithPageFilters` в виджетах (штатный механизм Filament 5). Значения фильтров **не валидируются Filament’ом** — сервис обязан нормализовать и ограничить период (например, максимум 366 дней), иначе получим дорогие запросы.

### 4.5. Модели

Все модели — `final`, `declare(strict_types=1)`, с typed relationships и casts. Тенантские модели используют трейт `BelongsToSeller`; исключения — глобальные справочники (`plans`, `marketplace_categories`, `marketplace_commission_rules`) и pivot-модель `SellerUser`, для которой scope задаётся явно через родительскую связь.

| Модель | Таблица | Tenant-scoped | Ключевые связи |
|---|---|---|---|
| `User` | `users` | нет | `belongsToMany(Seller)`, `lastSeller`, `notifications` |
| `Seller` | `sellers` | корень | `users`, `accounts`, `products`, `orders`, `subscription`, `plan` |
| `SellerUser` | `seller_user` | да (pivot) | `seller`, `user`, `invitedBy` |
| `SellerInvitation` | `seller_invitations` | да | `seller`, `invitedBy` |
| `Plan` | `plans` | нет | `subscriptions` |
| `Subscription` | `subscriptions` | да | `seller`, `plan`, `payments` |
| `Payment` | `payments` | да | `subscription`, `seller` |
| `Marketplace` | `marketplaces` | нет | `accounts`, `categories`, `commissionRules`; Ozon/WB + будущие |
| `MarketplaceAccount` | `marketplace_accounts` | да | `seller`, `marketplace`, `products`, `orders`, `campaigns` |
| `MarketplaceCategory` | `marketplace_categories` | нет | `marketplace`, `products`, `commissionRules` |
| `MarketplaceCommissionRule` | `marketplace_commission_rules` | нет | `marketplace`, `category` |
| `Product` | `products` | да | `seller`, `account`, `marketplace`, `category`, `parent`, `orderItems`, `stocks`, `metrics`, `prices`, `reviews` |
| `Order` | `orders` | да | `seller`, `account`, `marketplace`, `items` |
| `OrderItem` | `order_items` | да | `order`, `product` |
| `DailySellerMetric` | `daily_seller_metrics` | да | `seller` |
| `DailyAccountMetric` | `daily_account_metrics` | да | `seller`, `account` |
| `DailyProductMetric` | `daily_product_metrics` | да | `seller`, `product` |
| `Warehouse` | `warehouses` | да | `seller`, `stocks` |
| `Stock` | `stocks` | да | `seller`, `product`, `warehouse` |
| `StockMovement` | `stock_movements` | да | `seller`, `product`, `warehouse` |
| `Supply` | `supplies` | да | `seller`, `items` |
| `SupplyItem` | `supply_items` | да | `supply`, `product` |
| `AdCampaign` | `ad_campaigns` | да | `seller`, `account`, `stats` |
| `AdStatDaily` | `ad_stats_daily` | да | `seller`, `campaign` |
| `PriceHistory` | `price_history` | да | `seller`, `product` |
| `Competitor` | `competitors` | да | `seller`, `prices` |
| `CompetitorPrice` | `competitor_prices` | да | `seller`, `competitor`, `product` |
| `Review` | `reviews` | да | `seller`, `account`, `product` |
| `Question` | `questions` | да | `seller`, `account`, `product` |
| `FinanceTransaction` | `finance_transactions` | да | `seller`, `account` |
| `Payout` | `payouts` | да | `seller`, `account` |
| `UnitEconomicsSnapshot` | `unit_economics_snapshots` | да | `seller`, `product` |
| `Alert` | `alerts` | да | `seller`, `user` (read) |
| `ReportExport` | `report_exports` | да | `seller`, `user` |
| `SyncRun` | `sync_runs` | да | `seller`, `account` |
| `MarketplaceRawPayload` | `marketplace_raw_payloads` | да | `seller`, `account` |
| `ImpersonationLog` | `impersonation_logs` | да (nullable) | `impersonator`, `target`, `seller` |
| `SellerClaimRequest` | `seller_claim_requests` | да | P1, flow «ИНН уже занят» |

### 4.6. Сервисы и действия

Правило: **контроллеры и Filament-страницы не содержат бизнес-логики**. Они валидируют ввод и вызывают action/service.

| Класс | Ответственность |
|---|---|
| `Services\Analytics\DashboardMetricsService` | Считает KPI, дельты, sparkline’ы; кэширует по тенанту/периоду/маркетплейсу |
| `Services\Analytics\RevenueBreakdownService` | Выручка по категориям, магазинам, SKU; доли |
| `Services\Analytics\UnitEconomicsService` | Прибыль на единицу, маржа, точка безубыточности, сценарии «что если» |
| `Services\Analytics\StockForecastService` | Средние продажи, дни запаса, риск out-of-stock, план поставки |
| `Services\Analytics\AttentionService` | Формирует алерты: низкий остаток, ДРР выше порога, неотвеченные отзывы, ошибка синка |
| `Services\Analytics\PeriodService` | Нормализация периода, таймзона селлера, границы дней, сравнение с предыдущим периодом |
| `Services\Billing\PlanLimitService` | Проверка лимитов SKU/магазинов/пользователей, выдача понятных ошибок |
| `Services\Billing\SubscriptionService` | Trial, активация, смена плана, отмена, продление |
| `Services\Marketplace\MarketplaceRegistry` | Справочник активных маркетплейсов и их capabilities |
| `Services\Marketplace\MarketplaceManager` | Выбор драйвера по `marketplaces.code` (`ozon`, `wildberries`, fake) |
| `Services\Marketplace\Clients\Contracts\MarketplaceClient` | Контракт: products, orders, stocks, ads, finance, reviews, prices |
| `Services\Marketplace\Clients\FakeMarketplaceClient` | Детерминированная генерация данных для демо/тестов |
| `Services\Marketplace\Clients\OzonClient` | Скелет реального клиента: auth, rate limit, retry, mapping |
| `Services\Marketplace\Clients\WildberriesClient` | Скелет реального клиента |
| `Services\Marketplace\Sync\SyncOrchestrator` | `SyncRun`, чанки, upsert, агрегация, инвалидация кэша |
| `Services\Reports\ReportService` | Постановка выгрузки в очередь, формирование файла, signed URL |
| `Services\Demo\DemoResetService` | Сброс демо-тенанта, идемпотентный seed |
| `Services\Security\ImpersonationService` | Старт/стоп имперсонации, read-only режим, аудит, TTL |
| `Services\Security\ReadOnlyGuard` | Запрет `saving/deleting` в demo/impersonation read-only, не мешая Livewire-фильтрам |
| `Support\Identity\InnHasher` | Нормализация ИНН, blind index `inn_hash`, маска |
| `Support\Identity\Inn` | Value object: тип (10/12), checksum, маска |
| `Actions\Sellers\RegisterSellerAction` | Транзакция: user + seller + membership + trial subscription |
| `Actions\Marketplace\ConnectMarketplaceAccountAction` | Валидация, шифрование ключей, создание аккаунта |
| `Actions\Catalog\UpdateProductCostAction` | Обновление себестоимости + пересчёт снимка юнит-экономики |
| `Actions\Inventory\CreateSupplyPlanAction` | Расчёт потребности, создание `supply` + items |
| `Actions\Reviews\ReplyToReviewAction` | Сохранение ответа (пока локально), статус, аудит |
| `Actions\Billing\ChangeSubscriptionPlanAction` | Смена плана с сохранением цены и периода |
| `Actions\Impersonation\StartImpersonationAction` | Проверка прав, запуск сессии, redirect в кабинет |
| `Actions\Impersonation\StopImpersonationAction` | Возврат администратора, запись `ended_at` |

Value objects:

- `Support\Money\Money` — `fromKopecks()`, `plus()`, `minus()`, `multiply()`, `format()`, `toRubles()`.
- `Support\Money\Percent` — проценты с фиксированной точностью, без float.
- `Support\Period` — `start`, `end`, `timezone`, `previous()`, `days()`.

### 4.7. Enum’ы

`SellerStatus`, `LegalForm`, `SellerRole`, `MemberStatus`, `SubscriptionStatus`, `BillingCycle`, `OrderStatus`, `DeliveryType`, `ProductStatus`, `StockMovementType`, `SupplyStatus`, `AdCampaignType`, `AdCampaignStatus`, `ReviewStatus`, `Sentiment`, `FinanceTransactionType`, `PayoutStatus`, `AlertType`, `AlertSeverity`, `ReportType`, `ReportFormat`, `ExportStatus`, `SyncStatus`, `SyncType`, `ImpersonationMode`. Маркетплейс — не enum, а запись справочника `marketplaces` + драйвер по коду, чтобы добавлять новые площадки без миграции.

Все enum’ы — backed string, с `label()` и `color()` для Filament. Никаких «магических строк» в ресурсах и Blade. Для маркетплейсов используем `marketplaces.code` (string) и `MarketplaceRegistry`, а не закрытый enum.

### 4.8. Сидеры

| Сидер | Что создаёт | Объём |
|---|---|---|
| `MarketplaceSeeder` | Ozon, Wildberries + будущие (inactive) | 2–4 |
| `PlanSeeder` | 3 тарифа + лимиты + features | 3 |
| `AdminUserSeeder` | `super_admin`, `support`, `finance` | 3 |
| `SellerSeeder` | 3 селлера с уникальными ИНН, владельцы, команды | 3 + 10 |
| `MarketplaceAccountSeeder` | Ozon/WB аккаунты | 8 |
| `CatalogSeeder` | категории, правила комиссий, товары | 1 248 SKU |
| `OrderSeeder` | заказы и позиции за 90 дней | ~12 500 заказов |
| `StockSeeder` | склады, остатки, движения | ~2 500 остатков |
| `AdvertisingSeeder` | кампании и дневная статистика | 18 кампаний × 90 дней |
| `ReviewSeeder` | отзывы/вопросы + ответы | 600 / 120 |
| `FinanceSeeder` | транзакции и выплаты | ~20 000 |
| `MetricAggregationSeeder` | вызов агрегации daily_* | 3 уровня |
| `AlertSeeder` | алерты для демо | 12 |
| `DemoSeeder` | оркестратор демо-тенанта | — |

Сидеры должны быть **идемпотентными для справочников** и **пересоздаваемыми для транзакционных данных** через `php artisan demo:reset`. Демо-тенант помечается `sellers.is_demo = true`; сброс не трогает реальных клиентов.

### 4.9. Структура каталогов

```text
polka/
├── app/
│   ├── Actions/
│   │   ├── Admin/
│   │   ├── Billing/
│   │   ├── Catalog/
│   │   ├── Impersonation/
│   │   ├── Inventory/
│   │   ├── Marketplace/
│   │   ├── Reviews/
│   │   └── Sellers/
│   ├── Casts/
│   ├── Console/Commands/
│   ├── Contracts/Marketplace/
│   ├── Data/
│   │   ├── Analytics/
│   │   ├── Marketplace/
│   │   └── UnitEconomics/
│   ├── Enums/
│   ├── Filament/
│   │   ├── Admin/
│   │   │   ├── Pages/
│   │   │   ├── Resources/
│   │   │   └── Widgets/
│   │   ├── Seller/
│   │   │   ├── Pages/
│   │   │   ├── Resources/
│   │   │   └── Widgets/
│   │   └── Shared/
│   ├── Http/
│   │   ├── Controllers/
│   │   ├── Middleware/
│   │   └── Requests/
│   ├── Models/
│   ├── Policies/
│   ├── Providers/
│   │   ├── Filament/
│   │   ├── AppServiceProvider.php
│   │   └── MarketplaceServiceProvider.php
│   ├── Services/
│   │   ├── Analytics/
│   │   ├── Billing/
│   │   ├── Demo/
│   │   ├── Marketplace/
│   │   ├── Reports/
│   │   └── Security/
│   ├── Support/
│   │   ├── Identity/
│   │   ├── Money/
│   │   ├── Period/
│   │   └── Tenancy/
│   └── View/Components/Landing/
├── bootstrap/providers.php
├── config/
│   ├── filament.php
│   ├── marketplace.php
│   ├── polka.php
│   └── ...
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── docker/
│   ├── app/Dockerfile
│   ├── app/entrypoint.sh
│   ├── nginx/default.conf
│   └── php/opcache.ini
├── docs/
├── resources/
│   ├── css/
│   │   ├── app.css
│   │   └── filament/
│   │       ├── polka.css
│   │       ├── seller/theme.css
│   │       └── admin/theme.css
│   ├── fonts/
│   ├── js/
│   └── views/
│       ├── components/landing/
│       ├── filament/
│       │   ├── brand-logo.blade.php
│       │   ├── impersonation-banner.blade.php
│       │   └── widgets/
│       ├── landing/
│       └── layouts/
├── routes/
│   ├── web.php
│   └── console.php
├── tests/
│   ├── Arch/
│   ├── Feature/
│   └── Unit/
├── docker-compose.yml
├── docker-compose.prod.yml
├── Makefile
├── composer.json
├── package.json
├── vite.config.js
├── phpstan.neon
├── pint.json
└── .env.example
```

---

## 5. Технологии и точные версии

### 5.1. Версии на 2 декабря 2026

| Компонент | Версия | Почему |
|---|---|---|
| **PHP** | **8.4.x** (`php:8.4-fpm-alpine`) | Laravel 13 поддерживает PHP 8.3–8.5. 8.4 — зрелый, совместимый со всеми выбранными пакетами; `spatie/laravel-activitylog` 5.1.6 требует `^8.4`. |
| **Laravel** | **13.45.0** (`^13.45`) | Последняя стабильная на дату плана. |
| **Filament** | **5.12.4** (`^5.12.4`) | Актуальная стабильная ветка 5.x на дату плана. Требует Livewire 4.0+, Tailwind 4.1+, PHP 8.2+. |
| **PostgreSQL** | **18.x** (`postgres:18-alpine`) | JSONB, partial indexes, window functions, `timestamptz`. |
| **Redis** | **8.x** (`redis:8-alpine`) | Cache, session, queue, Horizon. |
| **Nginx** | **1.29.x** (`nginx:1.29-alpine`) | Стабильная mainline-ветка. |
| **Node.js** | **24 LTS** (`node:24-alpine`) | Сборка Vite/Tailwind. |
| **Tailwind CSS** | **4.3+** | Требование Filament 5. |
| **Livewire** | **4.4.10** (`^4.4`) | Обязательное требование Filament 5. |
| **Vite** | **8.x** | Штатный сборщик Laravel 13. |
| **Alpine.js** | **3.x** | Мобильное меню, FAQ, мелкие интеракции лендинга. |
| **Chart.js** | **4.x** (в составе Filament) | Графики через `ChartWidget`; отдельно на лендинге не используем. |
| **Docker Compose** | **v2** | `docker compose`. |

> Версии зафиксируем в `composer.lock` и `package-lock.json`. В `composer.json` — диапазоны, в lock — точные версии. Обновления — только через PR с прогоном тестов и `composer audit`.

### 5.2. Composer-пакеты

| Пакет | Версия | Роль |
|---|---|---|
| `laravel/framework` | `^13.45` | Ядро |
| `filament/filament` | `^5.12.4` | Панели, таблицы, формы, виджеты, charts |
| `livewire/livewire` | `^4.4.10` | Обязательная зависимость Filament 5 |
| `bezhansalleh/filament-shield` | `^4.3.1` | RBAC для админки, генерация permissions |
| `spatie/laravel-permission` | `^8.5.2` | Роли/права администраторов |
| `spatie/laravel-data` | `^4.23.1` | DTO для API-маппинга и сервисов |
| `spatie/laravel-activitylog` | `^5.1.6` | Аудит действий администраторов и критичных операций |
| `laravel/horizon` | `^5.52.0` | Очереди на Redis, мониторинг sync/export jobs |
| `stechstudio/filament-impersonate` | `^5.7.1` | Имперсонация для Filament 5; обёрнут нашим read-only и аудитом |
| `laravel/pint` (dev) | `^1.32.3` | Форматирование |
| `larastan/larastan` (dev) | `^3.15.0` | Статический анализ |
| `pestphp/pest` (dev) | `^5.3.7` | Тесты |
| `pestphp/pest-plugin-laravel` (dev) | `^5.x` | Laravel-плагин Pest |
| `rector/rector` (dev) | `^2.9.2` | Автоматические рефакторинги |
| `barryvdh/laravel-debugbar` (dev, local) | `^4.4.5` | Отладка локально, не в prod |
| `fakerphp/faker` (dev) | в составе Laravel | Русские тестовые данные |

**Не добавляем сейчас:** `maatwebsite/excel` (хватает нативного `ExportAction` с CSV/XLSX), `spatie/laravel-medialibrary` (изображения товаров приходят URL’ами из API), `laravel/cashier` (платежей нет), `laravel/sanctum` (публичного API нет).

> `stechstudio/filament-impersonate` — community-пакет (MIT), не официальный. Используем только как механику входа/выхода; права, read-only, причина, TTL и аудит — наши. Если security review или совместимость с 5.x вызовут вопросы, заменяем на собственный `ImpersonationService` (объём — ~1 день).

> Версии Filament/Livewire проверяем перед установкой: `composer show filament/filament livewire/livewire`, `composer audit`. Если выйдет security-патч в рамках 5.12.x, обновляемся до него, не меняя мажор.

### 5.3. NPM-пакеты

| Пакет | Версия | Роль |
|---|---|---|
| `vite` | `^8` | Сборка |
| `laravel-vite-plugin` | `^2` | Интеграция с Laravel |
| `tailwindcss` | `^4.1` | Стили лендинга и тема Filament |
| `@tailwindcss/vite` | `^4.1` | Tailwind 4 через Vite |
| `alpinejs` | `^3` | Интерактив лендинга |
| `@types/alpinejs` (dev) | `^3` | Типы, если понадобятся |

### 5.4. Почему не другие варианты

- **Laravel 12** — Laravel 13 уже стабилен с марта 2026, поддержка до 2028. Нет смысла стартовать на предыдущей ветке.
- **Livewire 3** — Filament 5 требует Livewire 4; откат на 3 невозможен без отката Filament.
- **Filament 4.x** — не используем: актуальная ветка 5.x, она требует Livewire 4 и даёт более свежий UI/API. Новый проект стартуем сразу на 5.12.4.
- **MySQL** — нет JSONB-индексов, partial unique indexes и такого удобного `timestamptz`; для аналитики PostgreSQL выигрывает.
- **SPA (Vue/React)** — лендинг и кабинет отлично живут на Blade + Livewire/Filament; SPA усложнит SEO, деплой и старт.
- **Микросервисы** — на старте это преждевременная сложность. Модульный монолит с чёткими границами доменов проще и дешевле.

### 5.5. Источники по версиям

- [Laravel 13 release notes / support policy](https://laravel.com/framework/docs/releases)
- [Filament 5 installation requirements](https://filamentphp.com/docs/5.x/introduction/installation)
- [Filament 5 multi-tenancy](https://filamentphp.com/docs/5.x/users/tenancy)
- [Filament 5 upgrade guide (Livewire 4)](https://filamentphp.com/docs/5.x/upgrade-guide)
- [Livewire 4 documentation](https://livewire.laravel.com/docs/4.x)
- [Packagist: filament/filament](https://packagist.org/packages/filament/filament)
- [Packagist: laravel/framework](https://packagist.org/packages/laravel/framework)
- [Packagist: stechstudio/filament-impersonate](https://packagist.org/packages/stechstudio/filament-impersonate)
- [Filament 5 dark mode](https://filamentphp.com/docs/5.x/styling/overview#dark-mode)

---

## 6. Дизайн и стилизация

### 6.1. Принцип

Максимально используем **нативные компоненты Filament**, а не рисуем с нуля:

- KPI — `StatsOverviewWidget` + `Stat` (sparkline через `->chart()`).
- Графики — `ChartWidget` с `getType()` = `line`/`doughnut`.
- Таблицы — `Table` с колонками, фильтрами, `ExportAction`.
- Карточки/секции — `Section`, `Card`, `Infolist`.
- Кнопки/бейджи — `Action`, `Badge`, `IconColumn`.
- Фильтры — `SelectFilter`, `DatePicker`, `Filter`.
- Настройки — `Section` + `TextInput`/`Select`/`Toggle`.

Кастомные Blade-вью — только для:

- KPI-карточки с дельта-пилюлей и sparkline (если нативный `Stat` не даёт нужной пиксельной точности);
- блока «Требует внимания»;
- waterfall юнит-экономики;
- промо-блока в сайдбаре;
- лендинга.

### 6.2. Кастомная тема Filament

```bash
php artisan make:filament-theme seller
php artisan make:filament-theme admin
```

Команда создаёт `resources/css/filament/{panel}/theme.css` и подключает `->viteTheme()`.

Структура:

```css
/* resources/css/filament/seller/theme.css */
@import '../../../../vendor/filament/filament/resources/css/theme.css';
@import '../polka.css';

@source '../../../../app/Filament/Seller/**/*';
@source '../../../../resources/views/filament/**/*';
@source '../../../../app/Livewire/**/*';
```

`polka.css` — общие токены, шрифты, light/dark-переопределения через официальные CSS hooks Filament 5:

```css
@theme {
    --color-paper: #f6f5f2;
    --color-card: #ffffff;
    --color-ink: #14161a;
    --color-ink-2: #3c414a;
    --color-muted: #7c818a;
    --color-line: #e7e4dd;
    --color-line-soft: #f0ede7;
    --color-indigo: #4f46e5;
    --color-indigo-soft: #eeecfd;
    --color-green: #0e9f6a;
    --color-green-soft: #e6f6ef;
    --color-amber: #d88400;
    --color-amber-soft: #fdf3e2;
    --color-red: #d9453d;
    --color-red-soft: #fdeceb;
    --radius-card: 20px;
    --font-sans: 'Inter', system-ui, sans-serif;
    --font-display: 'InterDisplay', 'Inter', sans-serif;
}

.dark {
    --color-paper: #0e1013;
    --color-card: #15181d;
    --color-ink: #f5f6f8;
    --color-ink-2: #c9cdd4;
    --color-muted: #8e949d;
    --color-line: #272b33;
    --color-line-soft: #1e2229;
    --color-indigo: #7c73ff;
    --color-indigo-soft: #1e1b3a;
    --color-green: #2dd4a0;
    --color-green-soft: #102a22;
    --color-amber: #f2a93b;
    --color-amber-soft: #2a2113;
    --color-red: #f26d66;
    --color-red-soft: #2c1717;
}

.fi-sidebar {
    background: var(--color-paper);
    border-right: 1px solid var(--color-line);
}

.fi-sidebar-item.fi-active {
    background: var(--color-card);
    border: 1px solid var(--color-line);
    box-shadow: var(--shadow-s);
}

.fi-wi-stats-overview-stat {
    border-radius: 16px;
    border: 1px solid var(--color-line);
    background: var(--color-card);
    box-shadow: var(--shadow-s);
}

.fi-ta {
    --table-header-font-size: 10px;
    --table-cell-font-size: 12.3px;
}
```

Точные классы и CSS-переменные сверяем с [CSS hooks Filament 5](https://filamentphp.com/docs/5.x/styling/css-hooks), а не цепляемся за случайные вложенные селекторы. Это важно для обновлений 5.x.

### 6.3. Tailwind 4 на лендинге

В Tailwind 4 нет обязательного `tailwind.config.js`: конфигурация — CSS-first через `@theme`.

```css
/* resources/css/app.css */
@import 'tailwindcss';

/* класс-ориентированный dark mode, чтобы совпадал с Filament */
@custom-variant dark (&:where(.dark, .dark *));

@theme {
    --color-paper: #f6f5f2;
    --color-ink: #14161a;
    --color-indigo: #4f46e5;
    --color-green: #0e9f6a;
    --font-display: 'InterDisplay', 'Inter', sans-serif;
    --radius-card: 20px;
}

@font-face {
    font-family: 'Inter';
    src: url('../fonts/InterVariable.woff2') format('woff2-variations');
    font-weight: 100 900;
    font-display: swap;
}
```

Если понадобится legacy-конфиг — только через `@config "./tailwind.config.js"`, но в новом проекте это не нужно.

### 6.4. Маппинг референса на Filament

| Элемент референса | Filament-компонент | Кастомизация |
|---|---|---|
| Sidebar 236 px, бежевый фон | `->sidebarWidth('236px')` / CSS hook `.fi-sidebar` | Фон `#FBFAF7`, граница, активный пункт — белая карточка |
| Tenant switcher «ИП Смирнов» | нативный tenant menu Filament | `getCurrentTenantLabel()`, иконка, подпись «3 магазина · Ozon + WB» |
| Breadcrumbs «Кабинет / Обзор» | нативный topbar | Локализация, разделитель |
| Сегмент «Все / Ozon / WB» | `Select`/`ToggleButtons` в `filtersForm` | Цветные точки Ozon/WB |
| Период «1–30 ноября» | `DatePicker` + пресеты | `1–30`, «7 дней», «90 дней», «Этот месяц» |
| «Экспорт» | `ExportAction` | Очередь, уведомление, CSV/XLSX |
| 4 KPI-карточки | `StatsOverviewWidget` | Кастомный `Stat` view: сумма, дельта-пилюля, sparkline |
| График выручки/прибыли | `ChartWidget` (`line`) | Два dataset, gradient fill, тёмный tooltip, сетка `#F1EFE9` |
| «Требует внимания» | custom `Widget` | Список алертов с иконками, цветами, CTA |
| Топ-товары | `TableWidget` | Компактная таблица, thumbnail, маржа, остаток-бар |
| Donut «Структура выручки» | `ChartWidget` (`doughnut`) | Cutout 72%, кастомная легенда HTML |
| Промо «Сценарии» | render hook sidebar footer | Градиент `#EEECFD → #F6F5FF` |
| Профиль пользователя | нативный user menu | Аватар, роль, переключатель темы |
| Баннер имперсонации | `stechstudio/filament-impersonate` banner | Текст, кнопка «Выйти», фиксированная позиция |
| Тёмная тема | `->darkMode()`, `ThemeMode` | Токены `.dark`, проверка контраста, отдельные chart-цвета |
| Лендинг hero | Blade + Tailwind | Сетка 700/1fr, статичный SVG-график |
| Features grid | Blade-компоненты | 4 колонки, карточки 236 px |
| Юнит-калькулятор | Livewire + сервис | Серверный расчёт, без дублирования логики в JS |

### 6.5. Графики

- Line chart: `borderWidth: 2`, `pointRadius: 0`, `pointHoverRadius: 5`, `tension: 0.35`, `fill: true`, gradient `rgba(79,70,229,.14) → transparent`.
- Цвета: выручка `#4F46E5`, прибыль `#0E9F6A`, расходы `#D9D3C6`, реклама `#F0A028`, возвраты `#C9C4B8`.
- Оси: подписи `#A6AAB1`, 10–11 px, сетка `#F1EFE9`, без вертикальных линий.
- Tooltip: фон `#14161A`, белый текст, скругление 10 px, формат `168 400 ₽`.
- Donut: `cutout: '72%'`, `borderWidth: 0`, `spacing: 2`, легенда — отдельный HTML-список, не встроенная легенда Chart.js (так в референсе).
- Waterfall юнит-экономики: **не Chart.js**, а серверный HTML/CSS (колонки с абсолютными высотами). Это точнее, доступнее и без JS.
- KPI sparkline: нативный `Stat::chart()`; если не хватит управления — SVG-путь, рассчитанный в PHP.

### 6.6. Таблицы

- Заголовки: 10 px, uppercase, letter-spacing 0.09em, `#9BA0A7`.
- Ячейки: 12.3 px, числа — `tabular-nums`, выравнивание вправо.
- Первая колонка — товар: thumbnail 30×30, название 600, SKU 10 px `#A6AAB1`.
- Границы: только нижние, `#F6F4EF`; без зебры.
- Статусы: soft-бейджи (`success`, `warning`, `danger`, `gray`), не яркие заливки.
- Пагинация: 25/50/100, по умолчанию 25.
- Мобильная версия: Filament сам превращает строки в stacked-карточки; проверяем, что суммы и бейджи не ломаются.
- Экспорт: `ExportAction` в header, `ExportBulkAction` для выбранных строк. Очередь + database notification. Не забыть опубликовать `make:queue-batches-table`, `make:notifications-table` и `filament-actions-migrations`.

### 6.7. Лендинг: секции

1. **Nav** — логотип «полка.», ссылки «Возможности», «Юнит-экономика», «Реклама», «Тарифы», «Войти», CTA «Подключить магазин».
2. **Hero** — eyebrow с точками Ozon/WB, H1 «Считайте прибыль, а не оборот», lede, два CTA, microcopy (14 дней бесплатно, API за 2 минуты, карта не нужна), справа — мокап дашборда с плавающей карточкой чистой прибыли.
3. **Trust strip** — 4 метрики: 2 400+ продавцов, 18,4 млрд ₽ оборота, 15 мин обновление, 4,9/5.
4. **Features** — 8 карточек: сводная аналитика, юнит-экономика, реклама и ДРР, остатки и поставки, цены и конкуренты, отзывы, финансы, карточки и SEO.
5. **How it works** — 4 шага: подключение, сбор данных, расчёт, решение.
6. **Unit calculator** — интерактивный блок «Сколько вы зарабатываете на одной кружке?» с ползунками; серверный расчёт через Livewire.
7. **Tariffs** — 3 плана, переключатель месяц/год, 14 дней trial, CTA.
8. **FAQ** — 6–8 вопросов, аккордеон на Alpine.
9. **Final CTA + footer** — повторный CTA, юридические ссылки, контакты, копирайт.

### 6.8. Тёмная тема (P0)

Референс содержит тёмный вариант калькулятора (`06-unit-dark.png`). Делаем dark mode сразу для **обеих панелей, лендинга и калькулятора**:

- в панелях: `->darkMode()` включён, `->defaultThemeMode(ThemeMode::Light)`, переключатель в user menu; выбор пользователя сохраняется Filament;
- на лендинге: класс `.dark` на `<html>`, переключатель в nav, запоминание в `localStorage` + `prefers-color-scheme` как дефолт;
- токены переопределяются в `.dark` (см. §6.2);
- chart-цвета, tooltip, сетка и статус-бейджи имеют отдельные dark-значения;
- таблицы: границы `#272B33`, hover `#1B1F25`, заголовки `#8E949D`;
- не используем чистый чёрный `#000` — фон `#0E1013`, карточки `#15181D`;
- контраст текста ≥ 4.5:1, проверяем axe/ручным чек-листом.

| Токен | Light | Dark |
|---|---|---|
| `--paper` | `#F6F5F2` | `#0E1013` |
| `--card` | `#FFFFFF` | `#15181D` |
| `--line` | `#E7E4DD` | `#272B33` |
| `--line-soft` | `#F0EDE7` | `#1E2229` |
| `--ink` | `#14161A` | `#F5F6F8` |
| `--ink2` | `#3C414A` | `#C9CDD4` |
| `--muted` | `#7C818A` | `#8E949D` |
| `--faint` | `#A6AAB1` | `#646A73` |
| `--indigo` | `#4F46E5` | `#7C73FF` |
| `--green` | `#0E9F6A` | `#2DD4A0` |
| `--amber` | `#D88400` | `#F2A93B` |
| `--red` | `#D9453D` | `#F26D66` |
| Ozon | `#005BFF` | `#4D8DFF` |
| WB | `#C2189C` | `#E44BBF` |

**QA:** скриншоты light/dark на 1600 и 390 px; проверка donut/line tooltip, disabled-состояний, фокуса, таблиц, пустых состояний. Тёмная тема не должна быть «инверсией» — сохраняем иерархию и мягкие поверхности.

### 6.9. Адаптивность и доступность

- Breakpoints: 640 / 768 / 1024 / 1280 / 1440.
- Лендинг: hero в одну колонку до 1024, мокап под текстом; features 4 → 2 → 1; таблицы в кабинете — stacked.
- Фокус-ринги: `2px solid #4F46E5` с offset 2 px, не убираем `outline`.
- Все иконки — с `aria-hidden`, текстовые кнопки — с понятным label.
- Контраст: `--muted` на белом проходит для 14 px+; для мелкого текста используем `--ink2`.
- `prefers-reduced-motion`: отключаем fade/slide-анимации.
- Формы: label всегда видим, ошибки — текстом, не только цветом.

### 6.10. «Никакой логики в Blade»

- Контроллер собирает `LandingPageData` (readonly DTO) и передаёт в view.
- Blade-компоненты получают типизированные props, не делают запросов и не считают деньги.
- Форматирование — методы `Money::format()`, `Period::label()`, `Plan::priceLabel()`.
- Условия — простые `@if` по заранее подготовленным флагам, без бизнес-расчётов.
- Калькулятор — Livewire-компонент с `rules()` и вызовом `UnitEconomicsService`; Blade только отображает `UnitEconomicsData`.
- Публичные формы — Form Request (`RegisterSellerRequest`, `DemoLoginRequest`, `ConnectMarketplaceRequest`); Filament-формы — Schema validation + `scopedUnique()`/`scopedExists()`.

---

## 7. Схема базы данных

### 7.1. Соглашения

| Правило | Решение |
|---|---|
| Tenant-ключ | `seller_id` (`unsignedBigInteger`, FK → `sellers.id`, index) во всех тенантских таблицах |
| Деньги | `bigint` в копейках; валюта — `char(3)`, по умолчанию `RUB` |
| Проценты | `decimal(5,2)` (0.00–100.00) или `decimal(8,4)` для точных ставок |
| Количества | `unsignedInteger` / `bigint` |
| Даты/время | `timestamptz` (UTC) для событий; `date` — для дневных агрегатов в таймзоне селлера |
| Внешние ID | `varchar(120)` + natural unique index |
| Сырые данные | `jsonb` + `received_at`, retention 30–90 дней |
| Soft deletes | `products`, `marketplace_accounts`, `sellers`, `users`; заказы и финансы не удаляем |
| Аудит | `activity_log` + `seller_id` в properties; критичные действия — отдельные события |
| Идемпотентность | `unique(marketplace_account_id, external_id)` + `upsert` |
| Версионирование ставок | `marketplace_commission_rules.valid_from/valid_to` |
| Удаление тенанта | soft delete + job анонимизации; не `cascade` по всем данным |

### 7.2. ER-диаграмма (ядро)

```mermaid
erDiagram
    USERS ||--o{ SELLER_USER : "memberships"
    SELLERS ||--o{ SELLER_USER : "members"
    SELLERS ||--o{ MARKETPLACE_ACCOUNTS : "owns"
    MARKETPLACES ||--o{ MARKETPLACE_ACCOUNTS : "defines"
    MARKETPLACES ||--o{ PRODUCTS : "categorizes"
    MARKETPLACES ||--o{ ORDERS : "sources"
    SELLERS ||--o{ PRODUCTS : "owns"
    SELLERS ||--o{ ORDERS : "owns"
    SELLERS ||--o{ ALERTS : "has"
    SELLERS ||--|| SUBSCRIPTIONS : "billed by"
    PLANS ||--o{ SUBSCRIPTIONS : "defines"
    MARKETPLACE_ACCOUNTS ||--o{ PRODUCTS : "lists"
    MARKETPLACE_ACCOUNTS ||--o{ ORDERS : "receives"
    MARKETPLACE_ACCOUNTS ||--o{ AD_CAMPAIGNS : "runs"
    PRODUCTS ||--o{ ORDER_ITEMS : "sold in"
    ORDERS ||--o{ ORDER_ITEMS : "contains"
    PRODUCTS ||--o{ STOCKS : "stored as"
    WAREHOUSES ||--o{ STOCKS : "holds"
    PRODUCTS ||--o{ DAILY_PRODUCT_METRICS : "aggregated"
    PRODUCTS ||--o{ REVIEWS : "reviewed"
    PRODUCTS ||--o{ PRICE_HISTORY : "priced"
    AD_CAMPAIGNS ||--o{ AD_STATS_DAILY : "measured"
    SUPPLIES ||--o{ SUPPLY_ITEMS : "contains"
    PRODUCTS ||--o{ SUPPLY_ITEMS : "planned in"
    USERS ||--o{ IMPERSONATION_LOGS : "impersonator"
    USERS ||--o{ IMPERSONATION_LOGS : "target"

    SELLERS {
        bigint id PK
        uuid public_id UK
        varchar name
        varchar legal_form
        char inn_hash UK
        varchar status
        bigint plan_id FK
        timestamptz trial_ends_at
    }
    MARKETPLACES {
        bigint id PK
        varchar code UK
        varchar name
        boolean is_active
        jsonb capabilities
    }
    USERS {
        bigint id PK
        varchar name
        varchar email UK
        bigint last_seller_id FK
        boolean is_demo
    }
    SELLER_USER {
        bigint id PK
        bigint seller_id FK
        bigint user_id FK
        varchar role
        varchar status
    }
    MARKETPLACE_ACCOUNTS {
        bigint id PK
        bigint seller_id FK
        bigint marketplace_id FK
        varchar external_client_id
        text credentials
        varchar status
        timestamptz last_sync_at
    }
    PRODUCTS {
        bigint id PK
        bigint seller_id FK
        bigint marketplace_account_id FK
        bigint marketplace_id FK
        varchar external_product_id
        varchar external_variant_id
        varchar external_sku
        varchar name
        bigint price
        bigint cost_price
        decimal commission_rate
    }
    ORDERS {
        bigint id PK
        bigint seller_id FK
        bigint marketplace_account_id FK
        bigint marketplace_id FK
        varchar external_order_id UK
        varchar status
        bigint total_amount
        timestamptz ordered_at
    }
    ORDER_ITEMS {
        bigint id PK
        bigint seller_id FK
        bigint order_id FK
        bigint product_id FK
        int quantity
        bigint unit_price
        bigint total_price
    }
    DAILY_SELLER_METRICS {
        bigint id PK
        bigint seller_id FK
        date date
        bigint revenue
        int orders_count
        bigint net_profit
    }
    DAILY_PRODUCT_METRICS {
        bigint id PK
        bigint seller_id FK
        bigint product_id FK
        date date
        bigint revenue
        int units_sold
        decimal margin
    }
    STOCKS {
        bigint id PK
        bigint seller_id FK
        bigint product_id FK
        bigint warehouse_id FK
        int quantity
        int available_quantity
        decimal days_of_stock
    }
    AD_CAMPAIGNS {
        bigint id PK
        bigint seller_id FK
        bigint marketplace_account_id FK
        varchar external_id
        varchar status
        bigint daily_budget
    }
    AD_STATS_DAILY {
        bigint id PK
        bigint seller_id FK
        bigint campaign_id FK
        date date
        bigint spend
        bigint revenue
        decimal drr
    }
    REVIEWS {
        bigint id PK
        bigint seller_id FK
        bigint product_id FK
        varchar external_review_id
        int rating
        varchar status
    }
    IMPERSONATION_LOGS {
        bigint id PK
        bigint impersonator_id FK
        bigint target_user_id FK
        bigint seller_id FK
        varchar mode
        timestamptz started_at
        timestamptz ended_at
    }
```

### 7.3. Таблицы по доменам

#### A. Тенанты, пользователи, доступ

**`sellers`** — корень тенанта.

| Поле | Тип | Примечание |
|---|---|---|
| `id` | bigint PK | Внутренний ID, не светим в URL |
| `public_id` | uuid unique | **Route key** для `/seller/{public_id}`; UUIDv7, генерируется при создании |
| `name` | varchar(160) | Отображаемое имя, в URL не попадает |
| `legal_form` | varchar(20) | `ip`, `ooo`, `self_employed`, `other` |
| `legal_name` | varchar(255) null | Полное наименование; маска в списках |
| `inn_ciphertext` | text | ИНН в зашифрованном виде (`encrypted` cast) |
| `inn_hash` | char(64) unique | Blind index: HMAC-SHA256 от нормализованного ИНН |
| `inn_last4` | char(4) | Для маски `••••••••1234` |
| `ogrnip` | char(15) null | ОГРНИП/ОГРН |
| `tax_system` | varchar(20) | `usn_6`, `usn_15`, `osno`, `npd`, `patent` |
| `currency` | char(3) | `RUB` |
| `timezone` | varchar(64) | `Europe/Moscow` |
| `status` | varchar(20) | `trial`, `active`, `suspended`, `cancelled` |
| `plan_id` | bigint FK null | Текущий план (снимок цены — в subscription) |
| `trial_ends_at` | timestamptz null | 14 дней |
| `onboarding_completed_at` | timestamptz null | |
| `settings` | jsonb null | Порог ДРР, уведомления, валюта отображения |
| `is_demo` | boolean default false | Демо-тенант |
| `created_at/updated_at` | timestamptz | |
| `deleted_at` | timestamptz null | Soft delete |

Индексы: `unique(public_id)`, `unique(inn_hash)`, `index(status)`, `index(plan_id)`, `index(is_demo)`.

**Один ИНН — один кабинет.** ИНН нормализуется (10 цифр для ООО, 12 для ИП), проверяется checksum, шифруется, а `inn_hash = HMAC-SHA256(normalized_inn, config('polka.inn_hash_key'))`. Уникальный индекс по `inn_hash` не даёт создать второй кабинет с тем же ИНН. При попытке регистрации с занятым ИНН показываем нейтральную ошибку и (P1) кнопку «Запросить доступ» — без раскрытия имени существующего кабинета. Полный ИНН не выводится в URL и списках; только `inn_last4`, полный — владельцу в настройках (P1, после повторной аутентификации).

**`users`**

`id`, `name`, `email` (lowercase, unique), `email_verified_at`, `password`, `remember_token`, `last_seller_id` FK null, `is_demo` bool, `locale` (ru), `timezone`, `timestamps`, `deleted_at`. Для админов — `activity_log` и MFA Filament.

**`seller_user`**

`id`, `seller_id`, `user_id`, `role` (`owner`, `admin`, `manager`, `analyst`, `accountant`), `status` (`active`, `invited`, `suspended`), `invited_by_id` null, `last_accessed_at` null, timestamps. `unique(seller_id, user_id)`, `index(user_id)`.

**`seller_invitations`**

`id`, `seller_id`, `email`, `role`, `token_hash` (не храним сырой токен), `expires_at`, `accepted_at`, `invited_by_id`, timestamps. `unique(seller_id, email, accepted_at)` — с оговоркой на null; проще `unique(seller_id, email)` и удаление/обновление при повторном приглашении.

**`plans`**

`id`, `code` unique (`start`, `growth`, `pro`), `name`, `description`, `price_monthly` (коп.), `price_yearly` (коп.), `currency`, `limits` jsonb (`skus`, `accounts`, `users`, `exports_per_month`), `features` jsonb, `is_active`, `sort_order`, timestamps.

**`subscriptions`**

`id`, `seller_id`, `plan_id`, `status` (`trialing`, `active`, `past_due`, `cancelled`, `expired`), `billing_cycle` (`monthly`, `yearly`), `price` (снимок цены), `currency`, `starts_at`, `ends_at`, `trial_ends_at`, `cancelled_at`, `provider` null, `external_id` null, `meta` jsonb, timestamps. Partial unique index: один активный/trial/past_due на `seller_id`.

**`payments`**

`id`, `seller_id`, `subscription_id`, `amount`, `currency`, `status`, `provider`, `external_id`, `paid_at`, `period_start`, `period_end`, `meta` jsonb, timestamps.

#### B. Маркетплейсы и справочники

**`marketplaces`** (глобальный справочник)

`id`, `code` unique (`ozon`, `wildberries`, `yandex_market`, `megamarket`), `name`, `brand_color`, `logo_path`, `is_active`, `capabilities` jsonb (`products`, `orders`, `stocks`, `ads`, `finance`, `reviews`, `prices`), `sort_order`, timestamps. Ozon и WB — active, остальные — inactive до появления драйвера.

**`marketplace_accounts`**

| Поле | Тип | Примечание |
|---|---|---|
| `id` | bigint PK | |
| `seller_id` | bigint FK | |
| `marketplace_id` | bigint FK | Ozon/WB/... |
| `name` | varchar(120) | «Ozon · Основной» |
| `external_client_id` | varchar(120) | Client-Id Ozon / seller ID WB |
| `credentials` | text | Зашифрованный JSON (Laravel `encrypted:array`), `$hidden` |
| `credential_last4` | char(4) null | Для UI, не секрет |
| `status` | varchar(20) | `connected`, `error`, `disabled`, `pending_integration` |
| `last_sync_at` | timestamptz null | |
| `last_success_at` | timestamptz null | |
| `sync_status` | varchar(20) | `idle`, `running`, `failed` |
| `settings` | jsonb null | |
| timestamps / softDeletes | | |

`unique(seller_id, marketplace_id, external_client_id)`, `index(seller_id, status)`.

**`marketplace_categories`** (глобальная): `id`, `marketplace_id`, `external_id`, `name`, `parent_id` self-FK, `path`, timestamps, `unique(marketplace_id, external_id)`.

**`marketplace_commission_rules`** (глобальная): `id`, `marketplace_id`, `category_id` null, `name`, `commission_percent` decimal(5,2), `logistics_per_unit` bigint, `storage_per_day` decimal(10,4), `valid_from`, `valid_to`, `meta` jsonb. Индекс `(marketplace_id, category_id, valid_from)`.

#### C. Каталог

**`products`** — продаваемая единица (SKU). Для WB-размеров используем `parent_product_id` и отдельные строки, чтобы не плодить ещё один уровень.

| Поле | Тип | Примечание |
|---|---|---|
| `id` | bigint PK | |
| `seller_id` | bigint FK | |
| `marketplace_account_id` | bigint FK | |
| `marketplace_id` | bigint FK | Денормализация для фильтров и индексов |
| `external_product_id` | varchar(120) | Ozon `product_id` / WB `nmID` |
| `external_variant_id` | varchar(120) null | Ozon SKU / WB `chrtID` |
| `external_sku` | varchar(120) | Ozon `offer_id` / WB `vendorCode` |
| `barcode` | varchar(64) null | |
| `parent_product_id` | bigint FK null | Группировка вариантов |
| `name` | varchar(255) | |
| `brand` | varchar(120) null | |
| `category_id` | bigint FK null | |
| `image_url` | varchar(500) null | |
| `status` | varchar(20) | `active`, `archived`, `blocked`, `out_of_stock` |
| `price` | bigint | Текущая цена, коп. |
| `old_price` | bigint null | Для скидки |
| `cost_price` | bigint null | Себестоимость |
| `commission_rate` | decimal(5,2) | Снимок ставки |
| `logistics_cost` | bigint | |
| `storage_cost` | bigint | |
| `tax_rate` | decimal(5,2) | |
| `currency` | char(3) | |
| `card_quality_score` | tinyint unsigned null | 0–100 |
| `attributes` | jsonb null | Характеристики, ключевые запросы |
| `source_updated_at` | timestamptz null | |
| timestamps / softDeletes | | |

Индексы: `unique(seller_id, marketplace_id, external_variant_id)` (partial where not null), `index(seller_id, status)`, `index(seller_id, marketplace_id, status)`, `index(seller_id, category_id)`, `index(seller_id, external_sku)`, `index(parent_product_id)`, `index(marketplace_account_id)`. Для поиска — `pg_trgm` GIN на `name`/`external_sku` (P1).

#### D. Продажи и агрегаты

**`orders`**

`id`, `seller_id`, `marketplace_account_id`, `marketplace_id`, `external_order_id` (posting number / order ID), `order_number` (человекочитаемый), `status` (`pending`, `assembled`, `shipped`, `delivered`, `cancelled`, `returned`), `delivery_type` (`fbo`, `fbs`, `dbs`, `rfbs`), `ordered_at`, `shipped_at`, `delivered_at`, `cancelled_at`, `currency`, `total_amount`, `discount_amount`, `commission_amount`, `logistics_amount`, `buyer_region`, `is_return`, `return_reason`, `source_updated_at`, `raw_hash`, timestamps.

`unique(marketplace_account_id, external_order_id)`, `index(seller_id, ordered_at)`, `index(seller_id, marketplace_id, ordered_at)`, `index(seller_id, status)`, `index(seller_id, delivery_type)`.

**`order_items`**

`id`, `seller_id`, `order_id`, `product_id`, `external_sku`, `quantity`, `unit_price`, `total_price`, `discount_amount`, `commission_amount`, `status`, timestamps. `index(seller_id, product_id)`, `index(order_id)`.

**Дневные агрегаты** — три таблицы, чтобы не ловить NULL в unique-индексах:

- `daily_seller_metrics`: `unique(seller_id, date)`; поля `revenue`, `orders_count`, `units_sold`, `units_returned`, `avg_order_value`, `commission_amount`, `logistics_amount`, `storage_amount`, `ads_spend`, `tax_amount`, `net_profit`, `buyout_rate`, `drr`, `margin`, timestamps.
- `daily_account_metrics`: `unique(seller_id, marketplace_account_id, date)`; те же поля.
- `daily_product_metrics`: `unique(seller_id, product_id, date)`; те же поля + `stock_days`.

Почему три таблицы: дневной дашборд читает `daily_seller_metrics`, страница магазина — `daily_account_metrics`, карточка товара — `daily_product_metrics`. Нет OR-фильтров и NULL-уникальности. Агрегация — сервисом, идемпотентно (`upsert`).

#### E. Остатки и поставки

**`warehouses`**: `id`, `seller_id`, `marketplace_id`, `external_id`, `name`, `city`, `type` (`fbo`, `fbs`, `transit`), `is_active`, timestamps. `unique(seller_id, marketplace_id, external_id)`.

**`stocks`**: `id`, `seller_id`, `product_id`, `warehouse_id`, `quantity`, `reserved_quantity`, `in_transit_quantity`, `available_quantity`, `avg_daily_sales` decimal(10,3), `days_of_stock` decimal(8,2), `source_updated_at`, timestamps. `unique(product_id, warehouse_id)`, `index(seller_id, days_of_stock)`.

**`stock_movements`**: `id`, `seller_id`, `product_id`, `warehouse_id`, `type` (`inbound`, `outbound`, `return`, `adjustment`, `writeoff`, `transfer`), `quantity`, `source_document`, `occurred_at`, `meta` jsonb, timestamps. `index(seller_id, occurred_at)`, `index(product_id, occurred_at)`.

**`supplies`**: `id`, `seller_id`, `marketplace_id`, `external_id` null, `name`, `status` (`draft`, `planned`, `in_transit`, `accepted`, `closed`), `planned_at`, `shipped_at`, `received_at`, `total_units`, `total_cost`, `currency`, timestamps.

**`supply_items`**: `id`, `seller_id`, `supply_id`, `product_id`, `quantity`, `cost_per_unit`, `total_cost`.

#### F. Реклама

**`ad_campaigns`**: `id`, `seller_id`, `marketplace_account_id`, `external_id`, `name`, `type` (`search`, `auto`, `auction`, `other`), `status` (`active`, `paused`, `ended`, `draft`), `daily_budget` bigint, `started_at`, `ended_at`, `settings` jsonb, timestamps. `unique(marketplace_account_id, external_id)`.

**`ad_stats_daily`**: `id`, `seller_id`, `campaign_id`, `date`, `impressions`, `clicks`, `ctr` decimal(6,3), `cpm` bigint, `cpc` bigint, `spend` bigint, `orders`, `revenue`, `drr` decimal(6,2), timestamps. `unique(campaign_id, date)`, `index(seller_id, date)`.

#### G. Цены и конкуренты

**`price_history`**: `id`, `seller_id`, `product_id`, `price`, `old_price`, `discount_percent` decimal(5,2), `source` (`api`, `manual`, `promotion`), `recorded_at`, timestamps. `index(seller_id, product_id, recorded_at)`.

**`competitors`**: `id`, `seller_id`, `marketplace_id`, `external_id`, `name`, `seller_name`, `url`, timestamps. `unique(seller_id, marketplace_id, external_id)`.

**`competitor_prices`**: `id`, `seller_id`, `competitor_id`, `product_id` null, `price`, `position` int null, `recorded_at`, timestamps. `index(seller_id, product_id, recorded_at)`.

#### H. Отзывы и вопросы

**`reviews`**: `id`, `seller_id`, `marketplace_account_id`, `product_id`, `external_review_id`, `rating` tinyint, `author_name`, `text`, `pros`, `cons`, `sentiment` (`positive`, `neutral`, `negative`), `status` (`new`, `answered`, `ignored`), `published_at`, `answered_at`, `response_text`, timestamps. `unique(marketplace_account_id, external_review_id)`, `index(seller_id, status, published_at)`, `index(product_id, published_at)`.

**`questions`**: `id`, `seller_id`, `marketplace_account_id`, `product_id`, `external_question_id`, `text`, `answer_text`, `status`, `published_at`, `answered_at`, timestamps. `unique(marketplace_account_id, external_question_id)`.

#### I. Финансы

**`finance_transactions`**: `id`, `seller_id`, `marketplace_account_id`, `external_id`, `type` (`sale`, `commission`, `logistics`, `storage`, `refund`, `penalty`, `payout`, `adjustment`), `amount` (signed bigint), `currency`, `occurred_at`, `period_start`, `period_end`, `document_number`, `description`, `raw_payload` jsonb null, timestamps. `unique(marketplace_account_id, external_id)`, `index(seller_id, occurred_at)`, `index(seller_id, type)`.

**`payouts`**: `id`, `seller_id`, `marketplace_account_id`, `external_id`, `amount`, `currency`, `status` (`pending`, `paid`, `failed`), `paid_at`, `period_start`, `period_end`, timestamps. `unique(marketplace_account_id, external_id)`.

**`unit_economics_snapshots`**: `id`, `seller_id`, `product_id`, `date`, `price`, `cost_price`, `commission`, `logistics`, `storage`, `ads`, `returns`, `tax`, `profit_per_unit`, `margin_percent`, `drr`, `break_even_units`, `payload` jsonb, timestamps. `unique(seller_id, product_id, date)`.

#### J. Операционные таблицы

**`alerts`**: `id`, `seller_id`, `type` (`stock_low`, `ad_drr`, `review_unanswered`, `price_drop`, `sync_error`), `severity` (`info`, `warning`, `critical`), `title`, `description`, `entity_type`, `entity_id`, `action_url`, `is_read`, `resolved_at`, timestamps. `index(seller_id, resolved_at)`, `index(seller_id, is_read)`.

**`report_exports`**: `id`, `seller_id`, `user_id`, `type`, `format` (`csv`, `xlsx`, `pdf`), `status` (`queued`, `processing`, `ready`, `failed`, `expired`), `params` jsonb, `file_path`, `file_size`, `expires_at`, `completed_at`, timestamps. `index(seller_id, created_at)`.

**`sync_runs`**: `id`, `seller_id`, `marketplace_account_id`, `type`, `status` (`queued`, `running`, `success`, `partial`, `failed`), `started_at`, `finished_at`, `stats` jsonb, `error_message`, timestamps. `index(marketplace_account_id, started_at)`, `index(seller_id, status)`.

**`marketplace_raw_payloads`**: `id`, `seller_id`, `marketplace_account_id`, `entity_type`, `external_id`, `payload` jsonb, `received_at`, timestamps. `index(marketplace_account_id, entity_type, received_at)`. Retention 30–90 дней, партиционирование по месяцу — P2.

**`impersonation_logs`**: `id`, `impersonator_id` FK users, `target_user_id` FK users, `seller_id` FK null, `mode` (`read_only`, `write`), `started_at`, `ended_at`, `ip`, `user_agent`, `meta` jsonb, timestamps. `index(impersonator_id, started_at)`, `index(target_user_id, started_at)`, `index(seller_id, started_at)`. Запись создаётся при входе и закрывается при выходе; TTL-сессии — 60 минут.

**`seller_claim_requests`** (P1): `id`, `seller_id`, `user_id`, `status` (`pending`, `approved`, `rejected`), `message`, `reviewed_by_id`, `reviewed_at`, timestamps. Нужна для сценария «ИНН уже занят, запросить доступ».

### 7.4. Индексы и ограничения

- На каждой тенантской таблице — `index(seller_id)` и составные индексы под фактические фильтры: `(seller_id, date)`, `(seller_id, status, created_at)`, `(seller_id, product_id, date)`.
- Уникальные ключи всегда включают `seller_id` или `marketplace_account_id`, чтобы не пересекаться между тенантами.
- `sellers.inn_hash` — unique blind index; `sellers.public_id` — unique route key. Полный ИНН в индексах не хранится.
- Для `products` — partial unique index:
  ```sql
  CREATE UNIQUE INDEX products_variant_unique
      ON products (seller_id, marketplace_id, external_variant_id)
      WHERE external_variant_id IS NOT NULL;
  ```
- Для активной подписки:
  ```sql
  CREATE UNIQUE INDEX subscriptions_one_active_per_seller
      ON subscriptions (seller_id)
      WHERE status IN ('trialing', 'active', 'past_due');
  ```
- FK: `restrictOnDelete` для справочников, `cascadeOnDelete` для дочерних строк заказа/поставки. Удаление селлера — soft delete + job, не каскад.
- `orders` и `finance_transactions` — кандидаты на партиционирование по месяцу после 10 млн строк. На старте — BRIN на `ordered_at`/`occurred_at`.
- JSONB-поля не индексируем без необходимости; для `attributes->>'key'` — GIN только после появления реальных запросов.

### 7.5. Ожидаемые объёмы демо-данных

| Таблица | Строк |
|---|---:|
| `products` | 1 248 |
| `orders` | ~12 500 |
| `order_items` | ~20 000 |
| `marketplaces` | 4 |
| `daily_seller_metrics` | 90 |
| `daily_account_metrics` | 270 |
| `daily_product_metrics` | ~112 000 |
| `stocks` | ~2 500 |
| `ad_stats_daily` | ~1 620 |
| `finance_transactions` | ~20 000 |
| `reviews` | 600 |
| `alerts` | 12 |
| `impersonation_logs` | 5–10 |

Это достаточно, чтобы дашборд выглядел живым, и при этом сидер укладывается в 60–90 секунд на ноутбуке.

### 7.6. Готовность к реальным API

Поля, которые уже есть и не потребуют ломки схемы:

- `external_product_id`, `external_variant_id`, `external_sku`, `barcode`;
- `external_order_id`, `external_review_id`, `external_question_id`, `external_id` у кампаний/транзакций/выплат;
- `source_updated_at`, `raw_hash`, `raw_payload`, `sync_runs`, `marketplace_raw_payloads`;
- `credentials` (encrypted), `credential_last4`, `status`, `last_sync_at`;
- `marketplaces` (`code`, `capabilities`, `is_active`) — добавление новой площадки без миграции;
- `marketplace_commission_rules` с периодами действия;
- `unit_economics_snapshots` для исторических расчётов;
- `idempotency` через natural unique + upsert.

---

## 8. Мультитенантность и безопасность

### 8.1. Модель тенанта

- **Tenant** — `Seller` (кабинет селлера). **Один ИНН = один кабинет.**
- Внутри тенанта — `marketplace_accounts` (Ozon, WB и будущие маркетплейсы из справочника `marketplaces`).
- Пользователь может состоять в нескольких `Seller` с разными ролями.
- URL кабинета — `/seller/{seller:public_id}` (UUIDv7). Ни ИНН, ни название, ни внутренний ID в URL не попадают.
- Все данные, кроме глобальных справочников (`plans`, `marketplaces`, `marketplace_categories`, `marketplace_commission_rules`), принадлежат тенанту через `seller_id`.

### 8.2. Контракты User

```php
<?php

declare(strict_types=1);

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasDefaultTenant;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Collection;

final class User extends Authenticatable implements FilamentUser, HasDefaultTenant, HasTenants
{
    public function sellers(): BelongsToMany
    {
        return $this->belongsToMany(Seller::class)
            ->using(SellerUser::class)
            ->withPivot(['role', 'status', 'last_accessed_at'])
            ->withTimestamps();
    }

    public function lastSeller(): BelongsTo
    {
        return $this->belongsTo(Seller::class, 'last_seller_id');
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->sellers()
            ->wherePivot('status', MemberStatus::Active->value)
            ->whereIn('sellers.status', [
                SellerStatus::Trial->value,
                SellerStatus::Active->value,
            ])
            ->get();
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $tenant instanceof Seller
            && $this->sellers()
                ->whereKey($tenant->getKey())
                ->wherePivot('status', MemberStatus::Active->value)
                ->whereIn('sellers.status', [
                    SellerStatus::Trial->value,
                    SellerStatus::Active->value,
                ])
                ->exists();
    }

    public function getDefaultTenant(Panel $panel): ?Model
    {
        return $this->getTenants($panel)
            ->firstWhere('id', $this->last_seller_id)
            ?? $this->getTenants($panel)->first();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(['super_admin', 'support', 'finance', 'analyst']),
            'seller' => $this->getTenants($panel)->isNotEmpty(),
            default => false,
        };
    }
}
```

Важно: `canAccessTenant()` — не просто «есть ли тенант в списке», а проверка **активного членства** и **допустимого статуса тенанта** (`trial` или `active`). Это защита от IDOR через подмену URL.

### 8.3. Модель Seller

```php
final class Seller extends Model implements HasCurrentTenantLabel
{
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'seller_user')
            ->using(SellerUser::class)
            ->withPivot(['role', 'status', 'last_accessed_at'])
            ->withTimestamps();
    }

    public function products(): HasMany { /* ... */ }
    public function orders(): HasMany { /* ... */ }
    public function accounts(): HasMany { /* ... */ }
    public function subscription(): HasOne { /* ... */ }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function getCurrentTenantLabel(): string
    {
        return 'Кабинет';
    }
}
```

`public_id` генерируется как UUIDv7 при создании (`Str::uuid7()`), неизменяем и не содержит персональных данных. `getRouteKeyName()` гарантирует, что Laravel и Filament резолвят тенанта по `public_id`, а не по `id`.

### 8.4. Панель Seller

```php
use Filament\Enums\ThemeMode;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View;

final class SellerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('seller')
            ->path('seller')
            ->login()
            ->tenant(
                Seller::class,
                slugAttribute: 'public_id',
                ownershipRelationship: 'seller',
            )
            ->tenantRegistration(RegisterSeller::class)
            ->tenantProfile(EditSellerProfile::class)
            ->tenantMiddleware([
                ApplyTenantScopes::class,
                EnsureSellerIsActive::class,
            ], isPersistent: true)
            ->discoverResources(in: app_path('Filament/Seller/Resources'), for: 'App\\Filament\\Seller\\Resources')
            ->discoverPages(in: app_path('Filament/Seller/Pages'), for: 'App\\Filament\\Seller\\Pages')
            ->discoverWidgets(in: app_path('Filament/Seller/Widgets'), for: 'App\\Filament\\Seller\\Widgets')
            ->pages([Dashboard::class])
            ->viteTheme('resources/css/filament/seller/theme.css')
            ->font('Inter')
            ->brandLogo(fn (): View => view('filament.brand-logo'))
            ->brandLogoHeight('26px')
            ->strictAuthorization()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->darkMode()
            ->defaultThemeMode(ThemeMode::Light)
            ->maxContentWidth(Width::Full);
    }
}
```

`ownershipRelationship: 'seller'` — глобальная настройка. `slugAttribute: 'public_id'` — в URL только GUID. `RegisterSeller::handleRegistration()` делегирует в `RegisterSellerAction`, чтобы публичная регистрация и Filament-регистрация создавали tenant + trial одинаково. В ресурсах дополнительно:

```php
final class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static ?string $tenantOwnershipRelationshipName = 'seller';

    protected static ?string $tenantRelationshipName = 'products';

    // ...
}
```

В Filament 5 это **static property**, а не метод. В старых примерах встречается `tenantOwnershipRelationshipName()` — в 5.x используем свойство; метод/геттер оставляем только если нужна динамика.

### 8.5. Три слоя изоляции

| Слой | Что делает | Где |
|---|---|---|
| 1. Filament tenancy | Scoped-запросы ресурсов, 404 на чужой record URL, авто-привязка `seller_id` при создании | `->tenant()`, `$tenantOwnershipRelationshipName` |
| 2. `TenantContext` + `SellerScope` | Глобальный scope на всех моделях с `BelongsToSeller`; работает в виджетах, relation manager’ах, экспортах, jobs | middleware + trait |
| 3. Политики и проверки | Кто внутри тенанта что может делать; отдельно — роли | `app/Policies` |

```php
final class TenantContext
{
    private ?Seller $seller = null;

    public function set(?Seller $seller): void
    {
        $this->seller = $seller;
    }

    public function get(): ?Seller
    {
        return $this->seller;
    }

    public function id(): ?int
    {
        return $this->seller?->getKey();
    }

    public function run(Seller $seller, Closure $callback): mixed
    {
        $previous = $this->seller;
        $this->seller = $seller;

        try {
            return $callback();
        } finally {
            $this->seller = $previous;
        }
    }
}
```

```php
final class SellerScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $sellerId = app(TenantContext::class)->id();

        if ($sellerId !== null) {
            $builder->where($model->qualifyColumn('seller_id'), $sellerId);
        }
    }
}
```

```php
trait BelongsToSeller
{
    protected static function bootBelongsToSeller(): void
    {
        static::addGlobalScope(new SellerScope());

        static::creating(function (Model $model): void {
            if ($model->getAttribute('seller_id') === null) {
                $sellerId = app(TenantContext::class)->id();

                if ($sellerId !== null) {
                    $model->setAttribute('seller_id', $sellerId);
                }
            }
        });
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }
}
```

`TenantContext` регистрируем как `scoped`, не `singleton`, чтобы не протекал между запросами в Octane/queue worker’ах:

```php
$this->app->scoped(TenantContext::class);
```

`ApplyTenantScopes` (persistent middleware):

```php
final class ApplyTenantScopes
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Seller) {
            app(TenantContext::class)->set($tenant);
        }

        return $next($request);
    }
}
```

Для jobs и консольных команд:

```php
app(TenantContext::class)->run($seller, function () use ($account): void {
    // все запросы внутри — только по этому seller_id
});
```

### 8.6. Подводные камни Filament tenancy

- `withoutGlobalScopes()` снимает и тенантский scope. Запрещаем в коде, кроме явного allowlist (например, админские агрегаты). Добавляем arch-тест.
- Filament re-resolves record при Livewire-запросе, но **не** перепроверяет модели, переданные в relation manager’ы, виджеты и modal table selects. Такие модели проверяем политикой/`authorize()` вручную.
- `unique`/`exists` в Laravel не применяют Eloquent scopes. В Filament используем `->scopedUnique()` / `->scopedExists()`.
- Авто-привязка `seller_id` не работает для `HasManyThrough`/`BelongsToThrough`. Такие связи настраиваем вручную.
- В админке нет tenant-контекста — там все запросы глобальные, но доступ ограничен ролями и политиками. Не включаем админские ресурсы в seller panel.
- Кэш и очереди всегда включают `seller_id` в ключ/полезную нагрузку. Джоба без tenant context не должна писать тенантские данные.

### 8.7. Роли внутри селлера

| Действие | Owner | Admin | Manager | Analyst | Accountant |
|---|:---:|:---:|:---:|:---:|:---:|
| Просмотр дашборда | ✅ | ✅ | ✅ | ✅ | ✅ |
| Просмотр товаров/заказов/остатков | ✅ | ✅ | ✅ | ✅ | ✅ |
| Редактирование себестоимости | ✅ | ✅ | ✅ | — | — |
| Управление рекламой | ✅ | ✅ | ✅ | — | — |
| Ответы на отзывы | ✅ | ✅ | ✅ | — | — |
| Финансы и выплаты | ✅ | ✅ | — | ✅ | ✅ |
| Экспорт отчётов | ✅ | ✅ | ✅ | ✅ | ✅ |
| Приглашение команды | ✅ | ✅ | — | — | — |
| Смена тарифа | ✅ | — | — | — | — |
| Удаление кабинета | ✅ | — | — | — | — |

Реализация: `SellerRole::canManageCatalog()`, `canManageTeam()`, `canManageBilling()`, `canViewFinance()`. Политики вызывают методы enum’а, а не размазывают `in_array()` по коду.

### 8.8. Админ-доступ

- `super_admin` — всё, включая тарифы, удаление и имперсонацию.
- `support` — просмотр селлеров/пользователей, sync retry, без финансов, секретов и имперсонации.
- `finance` — подписки, платежи, возвраты; без управления контентом.
- `analyst` — только чтение системной статистики.

Имперсонация — отдельное permission `impersonate`; по умолчанию только `super_admin`. `support` не получает её автоматически.

Shield и `spatie/laravel-permission` используем **только для админки**; роли селлера храним в `seller_user`, чтобы не включать teams-режим Spatie и не смешивать две модели доступа. Shield генерирует permissions по ресурсам/страницам. Политики дополнительно ограничивают опасные действия. `User::canAccessPanel('admin')` проверяет роль, а не просто `is_admin`.

### 8.9. Секреты маркетплейсов

- `marketplace_accounts.credentials` — Laravel `encrypted:array`; в БД шифротекст.
- Модель: `protected $hidden = ['credentials'];`, `protected function casts(): array { return ['credentials' => 'encrypted:array']; }`.
- В Filament **никогда** не выводим полный ключ. Только `credential_last4`, статус, дата обновления.
- Форма подключения: два поля (`client_id`, `api_key`), после сохранения — только «Заменить ключ» с повторным вводом.
- Ротация: `ConnectMarketplaceAccountAction` пишет audit-событие без секрета.
- В логи/трейсы не попадают заголовки авторизации; HTTP-клиент маскирует `Api-Key`/`Authorization`.
- `.env` — только `APP_KEY` и инфраструктурные секреты; ключи селлеров — в БД.

### 8.10. Демо-режим

- Отдельный тенант `is_demo = true`, отдельный пользователь `is_demo = true`.
- Вход по `/demo` — rate limit (например, 5 попыток/мин на IP), только чтение.
- Read-only demo: политики возвращают `false` на `create/update/delete`, а `ReadOnlyGuard` (глобальный listener `eloquent.saving/deleting`) бросает `AuthorizationException` на любую запись. Не блокируем все POST: Livewire-фильтры и пагинация — это тоже POST, но не мутация. Middleware дополнительно закрывает небезопасные controller-маршруты.
- Политики для demo-тенанта возвращают `false` на `create/update/delete`.
- Экспорт разрешён, но файлы содержат watermark «ДЕМО»; ссылки живут 1 час.
- `php artisan demo:reset` — ежедневно по расписанию, идемпотентно пересоздаёт данные.
- Demo-пользователь не может попасть в `/admin`, сменить email/пароль, пригласить команду.

### 8.11. Имперсонация (P0)

**Цель:** поддержка/владелец сервиса может посмотреть кабинет селлера его глазами, не зная пароль и не теряя аудит.

**Реализация:**

- пакет `stechstudio/filament-impersonate` `^5.7.1` (поддерживает Filament 5) — механика входа/выхода и баннер;
- наша обёртка `ImpersonationService` + `StartImpersonationAction`/`StopImpersonationAction`;
- действие `Impersonate` в `UserResource` и на странице пользователя;
- обязательное поле «Причина» (короткий текст) в модалке подтверждения;
- **read-only по умолчанию**: `ImpersonationMode::ReadOnly`; политики + `ReadOnlyGuard` (listener на `eloquent.saving/deleting`) блокируют любую запись, но не ломают Livewire-фильтры/пагинацию; middleware закрывает небезопасные controller-маршруты; исключение — служебная запись `ImpersonationLog` (закрытие сессии) и аудит;
- write-режим — P1, только `super_admin`, с отдельным подтверждением и записью в аудит;
- TTL сессии — 60 минут; по истечении — автоматический выход;
- баннер вверху: «Вы смотрите кабинет как {name}. Только чтение. Выйти»;
- запрещено: имперсонировать админа, самого себя, другого имперсонатора, пользователя без активного членства; вложенная имперсонация;
- во время имперсонации `/admin` недоступен;
- `canImpersonate()` / `canBeImpersonated()` на `User` + policy;
- запись в `impersonation_logs`: кто, кого, tenant, режим, причина, IP, UA, старт/конец;
- запись в `activity_log` для аудита;
- rate limit: 10 имперсонаций в час на админа;
- при выходе — `Auth::loginUsingId($impersonatorId)`, очистка сессионных ключей, редирект в админку;
- в логах и UI не показываем секреты маркетплейсов — даже в имперсонации.

**Тесты:** только `super_admin`; read-only блокирует запись; выход возвращает админа; TTL; нет вложенности; нет доступа в `/admin`; лог закрывается; причина обязательна.

### 8.12. Прочая безопасность

- **Auth:** email verification в prod, password reset, MFA для админов (Filament 5), session lifetime, secure cookies, `SameSite=Lax`.
- **CSRF/XSS:** стандартные Blade-экранирования, никаких `{!! !!}` с пользовательскими данными; rich-text отзывов санитизируем.
- **Mass assignment:** только `$fillable`/`$guarded`, DTO для публичных форм.
- **Rate limiting:** login, register, demo, public calculator, export, API webhooks.
- **Файлы:** приватный диск, tenant-путь `sellers/{id}/reports/...`, signed URL, TTL, антивирус — P2.
- **Аудит:** входы админов, смена тарифов, ротация ключей, удаление, экспорт, имперсонация.
- **Бэкапы:** ежедневный `pg_dump` + retention 14 дней; тест восстановления раз в месяц.
- **152-ФЗ / GDPR:** политика конфиденциальности, согласие, экспорт/удаление данных селлера, хранение в РФ (выбор провайдера — отдельно).
- **Заголовки:** CSP (после стабилизации inline-стилей Filament), HSTS, `X-Frame-Options`, `Referrer-Policy`.
- **Composer/npm audit** в CI; Dependabot/Renovate — P1.

### 8.13. Обязательные тесты изоляции и безопасности

1. Селлер A не видит товары/заказы/финансы селлера B в таблицах.
2. Прямой URL `/seller/{uuidB}/products/{productB}` → 404.
3. Виджет KPI для A считает только A.
4. `canAccessTenant()` для B → false, даже если подставить UUID в URL.
5. Экспорт для A не содержит строк B.
6. Relation manager не позволяет выбрать product B.
7. Job, запущенная для A, не пишет B.
8. `scopedUnique` не даёт создать SKU с дублем в другом тенанте.
9. Пользователь без членства не попадает в `/seller/{uuid}`.
10. Приостановленный тенант блокирует доступ, кроме страницы биллинга (по политике).
11. Второй `Seller` с тем же ИНН не создаётся; в ответе нет имени/данных существующего кабинета.
12. `public_id` — UUID, не последовательный ID; смена URL на чужой UUID → 404.
13. Имперсонация: только `super_admin`; read-only блокирует запись; TTL; выход возвращает админа; лог закрыт.
14. Имперсонация не даёт доступа в `/admin` и не показывает секреты маркетплейсов.
15. Полный ИНН не попадает в URL, API-ответы списков и логи; в UI — только last4.

---

## 9. Экраны и макеты

### 9.1. Референс: лендинг

![Лендинг «Полка» — референс](../seller-analytics/shots/01-hero.png)

Что переносим:

- Сетка: слева текст 700 px, справа мокап 656 px; отступы 80 px; nav 92 px.
- H1 63 px, акцент «прибыль» индиго, перенос строки после запятой.
- Lede 17.5 px, максимум 580 px.
- Два CTA: чёрная кнопка 50 px + ghost-кнопка «Демо-кабинет».
- Microcopy с зелёными галочками.
- Справа — карточка дашборда с радиусом 24 px, тенью `--shadow-l`, плавающей карточкой чистой прибыли.
- Внизу — полоса из 4 метрик.

**Адаптация под наши данные:** суммы и график берутся из `LandingPageData`, а не хардкодятся; для демо используем те же цифры, чтобы визуально совпадало.

### 9.2. Референс: кабинет селлера

![Дашборд селлера — референс](../seller-analytics/shots/03-dashboard.png)

Структура:

- Sidebar 236 px: логотип, tenant switcher, 7 основных пунктов, группа «Инструменты» (3 пункта), промо-блок, профиль.
- Topbar 60 px: breadcrumbs, сегмент «Все/Ozon/WB», период; экспорт — P1, в P0 кнопка скрыта.
- Content: заголовок «Обзор» + подпись + статус «Все системы работают».
- 4 KPI-карточки.
- Сетка 2/3 + 1/3: график выручки/прибыли и «Требует внимания».
- Сетка 2/3 + 1/3: топ-товары и структура выручки.

### 9.3. Wireframe лендинга (текстом)

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ [logo полка.]   Возможности  Юнит-экономика  Реклама  Тарифы   Войти  [CTA] │ 92px
├──────────────────────────────────────────────────────────────────────────────┤
│                                                                              │
│  (• Ozon • WB) Аналитика для продавцов...           ┌─────────────────────┐  │
│                                                     │ Обзор Товары ...    │  │
│  Считайте прибыль,                                  │ Выручка 3 842 900 ₽ │  │
│  а не оборот                                        │ ~~~~~~~~~~~~~~~     │  │
│                                                     │ Заказы ...          │  │
│  Подключите кабинеты Ozon и WB — ...                └─────────────────────┘  │
│                                                     ┌──────────────┐        │
│  [Подключить магазин →] [▶ Демо-кабинет]            │ Чистая прибыль│        │
│                                                     │ 612 400 ₽    │        │
│  ✓ 14 дней  ✓ API за 2 минуты  ✓ Карта не нужна     └──────────────┘        │
│                                                                              │
├──────────────────────────────────────────────────────────────────────────────┤
│  2 400+ продавцов   18,4 млрд ₽   15 мин   4,9/5                            │ 110px
└──────────────────────────────────────────────────────────────────────────────┘
```

### 9.4. Wireframe Seller Dashboard (текстом)

```text
┌───────────────────────┬──────────────────────────────────────────────────────────────┐
│  полка.               │  Кабинет / Обзор          [Все|Ozon|WB] [1–30 ноя] [Экспорт] │ 60
│  ┌─────────────────┐  ├──────────────────────────────────────────────────────────────┤
│  │ ИП Смирнов    ▾ │  │  Обзор                                  ● Все системы работают │
│  │ 3 магазина ...  │  │  3 магазина · данные обновлены 2 минуты назад                  │
│  └─────────────────┘  │                                                              │
│  ▣ Обзор              │  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐         │
│  ◇ Товары             │  │ Выручка  │ │ Заказы   │ │ Ср. чек  │ │ Прибыль  │         │
│  ◎ Реклама            │  │ 3 842 900│ │ 3 418    │ │ 1 124 ₽  │ │ 612 400 ₽│         │
│  ▤ Остатки            │  │ +12,4%   │ │ +8,1%    │ │ +2,6%    │ │ −3,1%    │         │
│  ⌂ Цены               │  └──────────┘ └──────────┘ └──────────┘ └──────────┘         │
│  ◻ Отзывы      12     │                                                              │
│  ▦ Финансы            │  ┌──────────────────────────────┐ ┌────────────────────────┐ │
│                       │  │ Выручка и чистая прибыль     │ │ Требует внимания 3     │ │
│  ИНСТРУМЕНТЫ          │  │ ~~~~~~~~~~~~~~~~~~~~~~~~~~~~ │ │ ⚠ Остаток 6 дней       │ │
│  ▦ Карточки           │  │ ~~~~~~~~~~~~~~~~~~~~~~~~~~~~ │ │ ⚠ ДРР 31%              │ │
│  ☰ Отчёты             │  │ ~~~~~~~~~~~~~~~~~~~~~~~~~~~~ │ │ ◻ 12 отзывов           │ │
│  ⚙ Настройки          │  └──────────────────────────────┘ └────────────────────────┘ │
│                       │                                                              │
│  ┌─────────────────┐  │  ┌──────────────────────────────┐ ┌────────────────────────┐ │
│  │ Попробуйте      │  │  │ Топ товаров по выручке       │ │ Структура выручки      │ │
│  │ «Сценарии»      │  │  │ Товар  Продажи  Выручка ...  │ │      ◕  41% / 27% ...  │ │
│  └─────────────────┘  │  └──────────────────────────────┘ └────────────────────────┘ │
│  (AC) Алексей С.      │                                                              │
└───────────────────────┴──────────────────────────────────────────────────────────────┘
```

Размеры: sidebar 236 px, topbar 60 px, content padding 22–26 px, gap 14–16 px, card radius 16–20 px.

URL в адресной строке: `/seller/0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f` — только `public_id`, без ИНН и названия.

### 9.5. Поток страниц

```mermaid
flowchart TB
    L[Лендинг /] --> R[Регистрация /register]
    L --> D[Демо /demo]
    L --> Login[Вход /seller/login]
    R --> S[Seller Dashboard /seller/{uuid}]
    Login --> S
    D --> S
    S --> P[Товары]
    P --> PE[Карточка товара]
    PE --> UE[Юнит-экономика P1]
    S --> O[Заказы]
    S --> St[Остатки]
    S --> A[Реклама]
    S --> Pr[Цены]
    S --> Rev[Отзывы]
    S --> F[Финансы]
    S --> Rep[Отчёты]
    S --> Set[Настройки: магазины, команда, подписка]
    Admin[Admin /admin] --> AS[Sellers]
    Admin --> AU[Users]
    Admin --> AI[Impersonation + audit]
    Admin --> AP[Plans: read-only P0 / CRUD P1]
    Admin --> ASub[Subscriptions P1]
    Admin --> AH[System Health P1]
```

### 9.6. Ключевые экраны, кроме дашборда

**Товары**

- Таблица: thumbnail, название + SKU/маркетплейс, цена, себестоимость, маржа, ДРР, остаток (бар), статус.
- Фильтры: маркетплейс, категория, статус, «маржа ниже X», «остаток < 7 дней».
- Действия: редактировать себестоимость, открыть карточку, экспорт.
- Карточка товара: KPI, график цены/продаж, юнит-экономика, остатки, отзывы, история цен.

**Заказы**

- Таблица: номер, дата, маркетплейс, статус, сумма, комиссия, логистика, регион.
- Фильтры: период, статус, магазин, регион, возвраты.
- Детали: позиции, финансовая расшифровка, таймлайн статусов.

**Остатки**

- Таблица: SKU, склад, остаток, резерв, в пути, средние продажи, дней запаса, риск.
- Фильтры: «критично < 7 дней», «избыток > 60 дней», склад.
- Действие: «Рассчитать поставку» → модалка с рекомендуемым количеством.

**Финансы**

- Сводка: начисления, комиссии, логистика, реклама, возвраты, налог, чистая прибыль.
- Таблица транзакций + выплаты.
- Экспорт P&L.

**Админка**

- P0: карточки «селлеры», «trial→paid», «активные магазины»; таблицы последних селлеров и пользователей; кнопка «Войти как»; журнал имперсонаций.
- P1: MRR, графики регистраций и выручки по тарифам, sync health, failed jobs, system health (БД, Redis, Horizon, диск, версия).
- Тарифы: P0 — read-only список; P1 — CRUD.


### 9.7. Тёмная тема

![Тёмный калькулятор — референс](../seller-analytics/shots/06-unit-dark.png)

Берём тёмный калькулятор как опорный макет:

- фон `#0E1013`, карточки `#15181D`, границы `#272B33`;
- индиго `#7C73FF`, зелёный `#2DD4A0`, янтарный `#F2A93B`, красный `#F26D66`;
- графики: те же данные, но сетка `#272B33`, подписи `#8E949D`, tooltip `#F5F6F8` на `#1B1F25`;
- таблицы: hover `#1B1F25`, без «светящихся» границ;
- переключатель темы — в user menu панелей и в nav лендинга; выбор сохраняется;
- контраст проверяем на всех состояниях, включая disabled и placeholder.

### 9.8. Имперсонация: баннер и поведение

```text
┌──────────────────────────────────────────────────────────────────────────────┐
│ ⚠ Вы смотрите кабинет как ИП Смирнов (владелец). Только чтение.   [Выйти]  │
└──────────────────────────────────────────────────────────────────────────────┘
```

- Баннер фиксирован сверху, не перекрывает topbar, виден на всех страницах seller panel.
- В режиме read-only скрыты/заблокированы кнопки создания, редактирования, удаления, импорта, ответа на отзыв.
- «Выйти» возвращает в `/admin/users/{id}` и закрывает `impersonation_logs.ended_at`.
- В админке на карточке пользователя — история имперсонаций: кто, когда, причина, длительность.
- В аудите — обе записи: старт и выход.

---

## 10. Docker и запуск одной командой

### 10.1. Сервисы

| Сервис | Образ | Порт | Назначение |
|---|---|---|---|
| `app` | custom `php:8.4-fpm-alpine` | 9000 (внутренний) | PHP-FPM, Laravel |
| `nginx` | `nginx:1.29-alpine` | `8080:80` | Веб-сервер, статика, fastcgi |
| `db` | `postgres:18-alpine` | 5432 (внутренний) | PostgreSQL |
| `redis` | `redis:8-alpine` | 6379 (внутренний) | Cache/session/queue |
| `queue` | тот же image, `php artisan horizon` | — | Очереди |
| `scheduler` | тот же image, `php artisan schedule:work` | — | Расписания |
| `mailpit` (dev, optional) | `axllent/mailpit` | `8025:8025` | Письма локально |
| `vite` (dev, optional) | `node:24-alpine` | `5173:5173` | HMR |

Пользователь просил `app, db, redis, nginx`; `queue` и `scheduler` добавляем как отдельные сервисы, потому что держать их внутри `app` — плохая практика для рестартов и масштабирования. Для локального демо они поднимаются вместе.

### 10.2. Dockerfile (multi-stage)

1. **composer stage** — `composer:2`, `composer install --no-dev --optimize-autoloader`.
2. **node stage** — `node:24-alpine`, `npm ci && npm run build`.
3. **runtime** — `php:8.4-fpm-alpine`:
   - extensions: `pdo_pgsql`, `pgsql`, `redis` (pecl), `intl`, `bcmath`, `gd`, `zip`, `opcache`, `pcntl`, `posix`; плюс `postgresql-client` для `pg_isready`;
   - `opcache.validate_timestamps=0` в prod, `=1` в dev;
   - php-fpm workers — `www-data`; entrypoint в dev запускается от root, чтобы поправить права bind mount, в prod — от `www-data` с заранее выставленными правами;
   - copy `vendor`, `public/build`, source;
   - entrypoint.

### 10.3. `docker-compose.yml` (схема)

```yaml
services:
  app:
    build:
      context: .
      dockerfile: docker/app/Dockerfile
      target: dev
    volumes:
      - .:/var/www/html
      - storage:/var/www/html/storage
    depends_on:
      db:
        condition: service_healthy
      redis:
        condition: service_healthy
    environment:
      APP_ENV: local
      DB_HOST: db
      REDIS_HOST: redis
      INN_HASH_KEY: ${INN_HASH_KEY:-dev-only-inn-hash-key-change-me}
      IMPERSONATION_READ_ONLY: 'true'
      IMPERSONATION_SESSION_TTL: '60'
    healthcheck:
      test: ["CMD-SHELL", "nc -z 127.0.0.1 9000 || exit 1"]
      interval: 10s

  nginx:
    image: nginx:1.29-alpine
    ports:
      - "8080:80"
    volumes:
      - .:/var/www/html:ro
      - ./docker/nginx/default.conf:/etc/nginx/conf.d/default.conf:ro
    depends_on:
      - app

  db:
    image: postgres:18-alpine
    environment:
      POSTGRES_DB: polka
      POSTGRES_USER: polka
      POSTGRES_PASSWORD: secret
    volumes:
      - pgdata:/var/lib/postgresql/data
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U polka -d polka"]
      interval: 5s
      retries: 10

  redis:
    image: redis:8-alpine
    command: redis-server --appendonly yes --maxmemory 256mb --maxmemory-policy allkeys-lru
    volumes:
      - redisdata:/data
    healthcheck:
      test: ["CMD", "redis-cli", "ping"]
      interval: 5s
      retries: 10

  queue:
    build:
      context: .
      dockerfile: docker/app/Dockerfile
      target: dev
    command: php artisan horizon
    volumes:
      - .:/var/www/html
    depends_on:
      db:
        condition: service_healthy
      redis:
        condition: service_healthy

  scheduler:
    build:
      context: .
      dockerfile: docker/app/Dockerfile
      target: dev
    command: php artisan schedule:work
    volumes:
      - .:/var/www/html
    depends_on:
      db:
        condition: service_healthy
      redis:
        condition: service_healthy

volumes:
  pgdata:
  redisdata:
  storage:
```

### 10.4. Entrypoint

```bash
#!/bin/sh
set -e

if [ ! -f .env ]; then
  cp .env.example .env
fi

if ! grep -q '^APP_KEY=base64:' .env; then
  php artisan key:generate --force
fi

until pg_isready -h "$DB_HOST" -p 5432 -U "$DB_USERNAME" >/dev/null 2>&1; do
  sleep 1
done

php artisan migrate --force

if [ "${APP_SEED:-false}" = "true" ]; then
  php artisan db:seed --force
fi

php artisan storage:link || true
php artisan optimize

# dev bind mount: права на storage/bootstrap cache (entrypoint в dev — root)
if [ "$(id -u)" = "0" ] && [ -d /var/www/html/storage ]; then
  chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
fi

exec php-fpm
```

В dev дополнительно `npm run dev` отдельным сервисом; в prod ассеты уже собраны.

### 10.5. Nginx

```nginx
server {
    listen 80;
    server_name _;
    root /var/www/html/public;
    index index.php;

    client_max_body_size 20m;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass app:9000;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        fastcgi_param DOCUMENT_ROOT $realpath_root;
    }

    location ~* \.(jpg|jpeg|png|webp|svg|woff2|css|js)$ {
        expires 30d;
        access_log off;
    }
}
```

### 10.6. Одна команда

```bash
make init
```

`make init`:

1. копирует `.env.example` → `.env` (если нет);
2. `docker compose build`;
3. `docker compose up -d`;
4. ждёт healthcheck;
5. генерирует ключ, мигрирует, сеет демо;
6. печатает URL и тестовые учётки.

После этого:

- Лендинг: `http://localhost:8080`
- Seller: `http://localhost:8080/seller/0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f` (демо-`public_id`)
- Admin: `http://localhost:8080/admin`
- Mailpit: `http://localhost:8025`

`make` targets: `init`, `up`, `down`, `build`, `migrate`, `seed`, `fresh`, `demo-reset`, `test`, `lint`, `stan`, `shell`, `logs`.

### 10.7. Production

`docker-compose.prod.yml`:

- без bind mounts, только образы;
- `APP_ENV=production`, `APP_DEBUG=false`;
- `opcache.validate_timestamps=0`, `realpath_cache_size`;
- секреты через env/secret manager, не в git;
- отдельные `queue`/`scheduler`, несколько реплик Horizon;
- `nginx` за TLS-терминатором (Traefik/Caddy/облачный LB);
- бэкапы `pg_dump` по cron, retention 14 дней;
- healthcheck `/up`;
- миграции — отдельным job/шагом деплоя, не в entrypoint (или с флагом `RUN_MIGRATIONS=true`);
- demo-сидер и demo-пользователь отключены;
- `INN_HASH_KEY` — отдельный секрет, не равен `APP_KEY`; ротация ключа требует пересчёта `inn_hash` (job);
- имперсонация включена только для `super_admin`, read-only, с аудитом;

---

## 11. Тестовые данные и сидеры

### 11.1. Сценарий демо

- **3 селлера:** «ИП Смирнов» (демо, 3 магазина), «ООО Ромашка» (2 магазина), «ИП Кузнецова» (1 магазин). У каждого — уникальный ИНН и свой `public_id`.
- **Демо-тенант:** `public_id = 0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f`, 3 магазина: Ozon «Основной», Ozon «Premium», WB «Основной».
- **Маркетплейсы:** Ozon и Wildberries — active; Яндекс.Маркет и Megamarket — inactive, показываются в настройках как «скоро».
- **Тарифы:** Старт 1 490 ₽/мес, Рост 3 990 ₽/мес, Про 7 990 ₽/мес; годовой −20%; лимиты SKU/магазинов/пользователей.
- **Имперсонация:** 2–3 demo-записи в `impersonation_logs` для наглядности журнала (started/ended, read-only).
- **Каталог:** 1 248 SKU, 6 категорий, 12 брендов, 48 активных хитов.
- **Период:** последние 90 дней относительно даты запуска (не жёстко «ноябрь 2026», чтобы демо не устаревало).
- **Заказы:** ~12 500 за 90 дней, статусы, возвраты, регионы.
- **Финансы:** начисления, комиссии, логистика, реклама, возвраты, налог, выплаты.
- **Отзывы:** 600, из них 12 без ответа; средняя оценка 4.6.
- **Реклама:** 18 кампаний, у 3 ДРР выше порога.
- **Остатки:** 2 500 строк, 6 SKU с запасом < 7 дней.
- **Алерты:** 12, из них 3 critical.

### 11.2. Реалистичные примеры

**Ozon:**

- SKU: `184-203-99`
- Posting: `18420399-0001-1`
- Товар: «Термокружка 500 мл, чёрная»
- Цена: 1 075 ₽; себестоимость 358 ₽; комиссия 15%; логистика 80 ₽; хранение 15 ₽; реклама 8,2%; возвраты 3%; налог 6%.
- Прибыль: 276 ₽/шт; маржа 25,7%; точка безубыточности 544 шт/мес при постоянных 150 000 ₽.
- Расшифровка: `1 075 − 358 − 161 − 80 − 15 − 88 − 32 − 65 = 276`.

**Wildberries:**

- SKU: `77-314-02`
- Заказ: `WB-2026-11-000456`
- Товар: «Органайзер для кухни, 4 секции»
- Цена: 899 ₽; себестоимость 310 ₽; комиссия 19%; логистика 95 ₽; хранение 12 ₽; реклама 6%; возвраты 2%; налог 6%.

**Категории:** «Дом и кухня», «Товары для дачи», «Электроника», «Текстиль», «Красота», «Зоотовары».

**Регионы:** Москва, Санкт-Петербург, Казань, Новосибирск, Екатеринбург, Краснодар, Ростов-на-Дону.

**Отзывы:** реалистичные русские тексты, 1–5 звёзд, тональность, отметка «ответ отправлен» (без реального API).

### 11.3. Согласованность чисел

В макете числа декоративные и местами не сходятся:

- `3 842 900 ₽ / 12 480 заказов ≈ 308 ₽` среднего чека, а в KPI указано `1 124 ₽`.
- `612 400 / 3 842 900 = 15,9%`, а маржинальность указана `18,2%`.
- Топ-4 товара дают `3 536 300 ₽` — 92% выручки при 1 248 SKU.

В сидере генерируем **согласованный** набор. Базовый вариант:

| Метрика | Значение |
|---|---:|
| Выручка за 30 дней | 3 842 900 ₽ |
| Заказы | 3 418 |
| Средний чек | 1 124 ₽ |
| Чистая прибыль | 612 400 ₽ |
| Маржинальность | 15,9% |
| ДРР | 7,4% |
| Выкуп | 92,4% |

Если важнее сохранить `18,2%` из макета, ставим прибыль `699 400 ₽`. Решение фиксируем на этапе сида; UI всегда считает, а не хардкодит.

### 11.4. Генерация

- Faker `ru_RU`, фиксированный seed для воспроизводимости.
- Временной ряд: тренд + недельная сезонность + шум; всплески на выходных; рост к концу периода.
- Заказы генерируются, затем `MetricAggregationService` считает `daily_*` из `order_items` — данные не расходятся.
- Финансы генерируются из заказов (sale/commission/logistics/refund) + отдельные выплаты.
- Остатки: стартовый запас, ежедневные списания по продажам, иногда поставка.
- Отзывы: привязка к топ-товарам, распределение оценок 5/4/3/2/1 = 60/25/8/4/3.
- Все суммы — целые копейки; проценты — decimal; округление — `Money::round()`.
- `public_id` — UUIDv7; ИНН — вымышленные, но с валидным checksum и уникальные; в сидере не хранится открытый ИНН в логах.

### 11.5. Учётки

| Роль | Email | Пароль | Доступ |
|---|---|---|---|
| Super admin | `admin@polka.test` | из `DEMO_ADMIN_PASSWORD` | `/admin` |
| Владелец демо | `owner@polka.test` | из `DEMO_OWNER_PASSWORD` | `/seller/0192f3a4-7c1e-7d3a-9b2f-1a2b3c4d5e6f` |
| Демо-гость | `demo@polka.test` | генерируется/ротация | тот же UUID, read-only |
| Аналитик | `analyst@polka.test` | из env | только просмотр |
| Бухгалтер | `accountant@polka.test` | из env | финансы |

В prod-сидере нет дефолтных паролей: он падает, если `DEMO_*_PASSWORD` не задан или равен `password`. В README — предупреждение.

### 11.6. Сброс демо

```bash
php artisan demo:reset
```

- Удаляет только данные `sellers.is_demo = true` (транзакционно удаляет и пересоздаёт), включая demo `impersonation_logs`.
- Не трогает реальных клиентов и реальный аудит.
- Идемпотентен.
- Запускается по расписанию раз в сутки в 04:00 MSK.
- Логирует длительность и количество строк.

---

## 12. Заглушки интеграций маркетплейсов

### 12.1. Контракт

```php
interface MarketplaceClient
{
    /** Код маркетплейса: ozon, wildberries, ... */
    public function code(): string;

    /** Умеет ли драйвер работать с возможностью (orders, ads, finance, ...) */
    public function supports(string $capability): bool;

    /** @return iterable<ProductData> */
    public function products(MarketplaceAccount $account, ?CarbonImmutable $since = null): iterable;

    /** @return iterable<OrderData> */
    public function orders(MarketplaceAccount $account, Period $period): iterable;

    /** @return iterable<StockData> */
    public function stocks(MarketplaceAccount $account): iterable;

    /** @return iterable<AdCampaignData> */
    public function campaigns(MarketplaceAccount $account): iterable;

    /** @return iterable<FinanceTransactionData> */
    public function finance(MarketplaceAccount $account, Period $period): iterable;

    /** @return iterable<ReviewData> */
    public function reviews(MarketplaceAccount $account, ?CarbonImmutable $since = null): iterable;
}
```

- `FakeMarketplaceClient` — детерминированные ответы для демо/тестов.
- `OzonClient`/`WildberriesClient` — скелеты: HTTP-клиент, base URL, auth-заголовки, rate limiter, retry/backoff, mapping в DTO. Пока бросают `NotImplementedException` или работают в dry-run.
- `MarketplaceRegistry` читает активные записи `marketplaces` и их `capabilities`; `MarketplaceManager` выбирает драйвер по коду маркетплейса. Для Ozon/WB — реальные скелеты, для остальных — `UnsupportedMarketplaceClient` (sync отключён, UI показывает «скоро»).

### 12.2. Sync pipeline

```mermaid
flowchart LR
    A[Marketplace API] --> B[SyncMarketplaceAccountJob]
    B --> C[SyncRun record]
    C --> D[Entity jobs: products/orders/stocks/ads/finance/reviews]
    D --> E[Upsert by external_id]
    E --> F[AggregateDailyMetricsJob]
    F --> G[(daily_*_metrics)]
    G --> H[Cache invalidation]
    H --> I[Filament widgets]
```

- `SyncRun` фиксирует старт, конец, статистику, ошибки.
- Upsert по natural keys; `source_updated_at` защищает от старых данных.
- Rate limit: отдельный limiter на аккаунт; 429 → exponential backoff.
- Idempotency: повторный запуск не создаёт дубли.
- Webhooks — P2: контроллеры с проверкой подписи, запись в очередь, идемпотентность по event ID.
- Raw payload — в `marketplace_raw_payloads` с retention.

### 12.3. Конфиг

```php
// config/marketplace.php
return [
    'default' => env('MARKETPLACE_DRIVER', 'fake'),

    'drivers' => [
        'ozon' => App\Services\Marketplace\Clients\OzonClient::class,
        'wildberries' => App\Services\Marketplace\Clients\WildberriesClient::class,
        'fake' => App\Services\Marketplace\Clients\FakeMarketplaceClient::class,
    ],

    'clients' => [
        'ozon' => [
            'base_url' => env('OZON_BASE_URL', 'https://api-seller.ozon.ru'),
            'timeout' => 30,
            'retries' => 3,
        ],
        'wildberries' => [
            'base_url' => env('WB_BASE_URL', 'https://suppliers-api.wildberries.ru'),
            'timeout' => 30,
            'retries' => 3,
        ],
    ],

    'sync' => [
        'chunk' => 500,
        'raw_payload_retention_days' => 30,
    ],
];
```

### 12.4. Что намеренно не реализуем сейчас

- OAuth/ключи реальных кабинетов.
- Полный набор эндпоинтов и их версии.
- Webhooks и push-уведомления.
- Двустороннюю запись (ответы на отзывы, изменение цен, поставки) — только заглушки действий.
- Фискальные документы и 1С.
- Драйверы Яндекс.Маркет, Megamarket и др. — P2; справочник `marketplaces`, UI и capabilities уже готовы.

---

## 13. Тестирование и Definition of Done

### 13.1. Пирамида тестов

| Уровень | Что проверяем | Инструмент |
|---|---|---|
| Unit | `Money`, `Percent`, `Period`, `UnitEconomicsService`, `StockForecastService`, `PlanLimitService` | Pest |
| Feature | регистрация, tenant isolation, dashboard, exports, demo, admin access | Pest + Laravel |
| Filament 5 / Livewire 4 | таблицы/формы/политики через Livewire-тесты | Pest + `livewire()` |
| Arch | strict types, final classes, запрет `dd/dump/var_dump`, `env()` вне config, `withoutGlobalScopes` вне allowlist | Pest arch |
| Static | Larastan level 8 (цель — 9), Pint, Rector dry-run | CI |
| Smoke | `docker compose up`, миграции, сидер, логин, дашборд | CI/manual |

### 13.2. Обязательные тесты

- Расчёт юнит-экономики на эталонном примере (276 ₽, 25,7%, 544 шт).
- Деление на ноль / отрицательная маржа / пустые данные.
- Период: границы месяца, таймзона, переход на летнее время (для регионов с DST).
- Dashboard: дельты к предыдущему периоду, фильтр по маркетплейсу.
- Tenant isolation: 15 сценариев из §8.13.
- Регистрация: создаёт seller + membership + trial, транзакционно; при ошибке — rollback.
- ИНН: checksum, 10/12 цифр, уникальность `inn_hash`, повторная регистрация отклоняется без раскрытия данных.
- `public_id`: UUIDv7, неизменяем, не последовательный; чужой UUID → 404.
- Имперсонация: права, read-only, TTL, выход, аудит, запрет `/admin`.
- Маркетплейсы: `MarketplaceRegistry` отдаёт только active; неизвестный код не ломает sync.
- Лимиты плана: нельзя добавить 501-й SKU на тарифе с лимитом 500.
- Demo: read-only, нельзя изменить данные, нельзя в админку.
- Export: строки только текущего тенанта, файл удаляется по TTL.
- Admin: support не видит финансы; finance не управляет пользователями.
- Arch: нет `dd`, `env`, `withoutGlobalScopes` вне allowlist.

### 13.3. CI

GitHub Actions (или GitLab CI):

1. `composer install --no-interaction --prefer-dist`.
2. `npm ci && npm run build`.
3. `php artisan migrate --force` на PostgreSQL 18 + Redis 8.
4. `php artisan test --parallel`.
5. `vendor/bin/phpstan analyse`.
6. `vendor/bin/pint --test`.
7. `composer audit`.
8. `docker build` (опционально, на тег).

### 13.4. Производительность

- Дашборд: < 500 мс на прогретом кэше, < 1.5 с на холодном при 112k `daily_product_metrics`.
- Не более 20 SQL-запросов на дашборд; виджеты не делают N+1.
- Экспорт 20k строк — в очереди, не в HTTP-запросе.
- Индексы проверяем `EXPLAIN (ANALYZE, BUFFERS)` на ключевых запросах.
- Кэш: 5 минут для дашборда, 60 секунд для бейджей, инвалидация по `seller:{id}:metrics:version`.
- `StatsOverviewWidget` без polling; `ChartWidget` без polling.
- Lazy-виджеты для блоков ниже первого экрана.

### 13.5. Design QA

- Сверка с `01-hero.png`, `02-features.png`, `03-dashboard.png`, `04-unit.png`, `06-unit-dark.png` на 1600 px и 390 px.
- Отступы, радиусы, тени, цвета — по токенам, не «на глаз».
- Все состояния: loading, empty, error, disabled, hover, focus, active.
- Таблицы: длинные названия, нулевые значения, отрицательные суммы, отсутствие изображения.
- Мобильная версия: sidebar drawer, KPI 2×2, графики не обрезаются, таблицы stacked.
- Тёмная тема — P0: отдельные скриншоты, контраст, chart-цвета, таблицы, пустые состояния.
- Имперсонация — P0: баннер, read-only, выход, журнал; проверка на 1600 и 390 px.
- URL кабинета — только `public_id`; проверяем, что ИНН/название не утекают в HTML/URL/логи.

### 13.6. Definition of Done

- Функционал этапа работает на демо-данных.
- Тесты и статический анализ зелёные.
- Нет SQL-запросов в Blade, нет бизнес-логики в контроллерах.
- Все tenant-запросы проходят через scope/политику.
- Дизайн сверен с референсом.
- README и `.env.example` обновлены.
- Docker-сборка воспроизводится с нуля.
- Нет секретов в git/логах.
- Для новых полей — миграция, factory, сидер, тест.
- ИНН не хранится открытым; `inn_hash` уникален; в UI только last4.
- `public_id` — UUIDv7, не последовательный ID; все ссылки кабинета используют его.
- Имперсонация read-only, с причиной, TTL и закрытым логом.
- Dark mode проверен на обеих панелях и лендинге.

---

## 14. Риски и меры

| Риск | Вероятность | Влияние | Мера |
|---|---|---|---|
| Утечка данных между тенантами | Средняя | Критичное | 3 слоя защиты, 15 тестов изоляции, code review, пентест перед prod |
| Слишком глубокая кастомизация Filament и хрупкие CSS-селекторы | Высокая | Среднее | Только официальные CSS hooks, минимум кастомных Blade, визуальная регрессия |
| Расхождение макета и нативных компонентов | Высокая | Среднее | Сначала нативные компоненты + тема; кастомные вью только для 4 блоков |
| Медленный дашборд на больших данных | Средняя | Высокое | `daily_*` агрегаты, индексы, кэш, лимит периода, EXPLAIN |
| Ошибки денежных расчётов | Средняя | Высокое | Копейки, `Money`, эталонные тесты, округление в одном месте |
| Таймзоны и границы дней | Средняя | Среднее | UTC в БД, `date` в таймзоне селлера, тесты на границы |
| Реальные API окажутся другими | Высокая | Среднее | Контракты, DTO, mapping layer, fake-драйвер, raw payload |
| Демо-аккаунт абьюзят | Средняя | Низкое | Read-only, rate limit, ежедневный reset, watermark |
| Расползание скоупа (8 разделов + админка + лендинг) | Высокая | Высокое | P0/P1/P2, P0-демо после этапа 8, P1 — отдельным спринтом |
| Filament 5 + Livewire 4: плагины/экосистема | Средняя | Среднее | Пин версий, проверка Shield/Impersonate на 5.x, smoke-тесты, fallback на in-house имперсонацию |
| Утечка/компрометация ИНН | Низкая | Высокое | Шифрование, blind index, маска, запрет в URL/логах, доступ только владельцу |
| Ротация `INN_HASH_KEY` ломает уникальность | Низкая | Высокое | Отдельный секрет, job пересчёта, documented runbook, бэкап ключа |
| Абьюз имперсонации | Низкая | Высокое | Только super_admin, read-only, причина, TTL, аудит, rate limit, запрет `/admin` |
| Низкий контраст dark mode | Средняя | Среднее | Токены, axe, ручная проверка, скриншоты light/dark |
| Дубликат ИНН при регистрации | Средняя | Среднее | Нейтральная ошибка, claim flow P1, без раскрытия данных |
| Юридические требования 152-ФЗ | Средняя | Высокое | Консультация юриста, хостинг в РФ, политика, согласие, удаление данных |

---

## 15. Открытые вопросы

### Уже зафиксировано

1. **Tenant = кабинет селлера, 1 ИНН = 1 кабинет**, URL — только `public_id` (UUIDv7). ✅
2. **Сначала P0**, реклама/отзывы/цены/юнит-экономика — P1. ✅
3. **Тарифы:** 3 плана (Старт 1 490 ₽, Рост 3 990 ₽, Про 7 990 ₽, годовой −20%); CRUD в админке — P1. ✅
4. **Dark mode и имперсонация — в первой итерации.** ✅
5. **Стек:** Laravel 13.45, Filament 5.12.4, Livewire 4.4, PHP 8.4, PostgreSQL 18, Redis 8. ✅

### Требует подтверждения

1. **Дубликат ИНН.** В P0 показываем нейтральную ошибку «Кабинет с таким ИНН уже существует» и не раскрываем данные. Flow «Запросить доступ» (claim request) — P1. Ок?
2. **Имперсонация в P0 — только read-only.** Write-режим (если реально нужен) — P1, с отдельным подтверждением. Ок?
3. **P0-админка минимальная:** Sellers/Users, карточка селлера, имперсонация, журнал, счётчики; тарифы read-only. Полный CRUD тарифов/подписок — P1. Ок?
4. **Тарифные лимиты:** Старт — 1 магазин / 500 SKU / 3 пользователя; Рост — 3 / 3 000 / 10; Про — 10 / 20 000 / 30. Нужны другие цифры?
5. **Демо-бренд:** оставляем «ИП Смирнов» и товары из референса? ИНН демо — вымышленный, но проходящий checksum.
6. **Полный ИНН в UI:** показываем только владельцу в настройках после повторной аутентификации (P1); в списках/админке — только last4. Ок?
7. **Платежи:** в P0 только trial и ручное управление в админке; провайдер — позже. Ок?
8. **Юридические тексты, домен, SMTP** — вне кода, нужны от вас.

---

## 16. Следующий шаг

1. Подтвердить 4–8 пунктов из §15 (дубликат ИНН, read-only имперсонация, P0-админка, лимиты тарифов).
2. Зафиксировать дизайн-токены light/dark и структуру панелей.
3. После «go» — этап 1: каркас Laravel 13 + Filament 5 + Livewire 4 + Docker + tenant-скелет с `public_id` + CI.
4. Первый видимый результат — через 2–3 дня: `make init`, рабочие `/seller/{uuid}` и `/admin`, пустые, но стилизованные дашборды, переключение light/dark.
5. Второй результат — через 8–10 дней: дашборд с KPI/графиками на демо-данных, изоляция тенантов и имперсонация, покрытые тестами.
6. P0-демо целиком — через 6–7 недель.

---

### Приложение A. Быстрый чек-лист перед кодингом

- [x] Tenant = `Seller`, 1 ИНН = 1 кабинет.
- [x] URL — только `public_id` (UUIDv7), без ИНН/названия.
- [x] Стек: Laravel 13.45, Filament 5.12.4, Livewire 4.4, PHP 8.4, PostgreSQL 18, Redis 8.
- [x] Сначала P0, P1 — отдельным спринтом.
- [x] 3 тарифа предложены; CRUD в админке — P1.
- [x] Dark mode — P0.
- [x] Имперсонация — P0, read-only.
- [ ] Подтверждены лимиты тарифов.
- [ ] Подтверждён flow при дубликате ИНН.
- [ ] Подтверждён объём P0-админки.
- [ ] Утверждён демо-бренд и данные.
- [ ] Утверждён дизайн-язык (токены, шрифты, радиусы).
- [ ] Понятно, кто даёт юридические тексты.
- [ ] Согласована дата демо.

### Приложение B. Полезные ссылки

- [Laravel 13 — release notes](https://laravel.com/framework/docs/releases)
- [Filament 5 — installation](https://filamentphp.com/docs/5.x/introduction/installation)
- [Filament 5 — tenancy](https://filamentphp.com/docs/5.x/users/tenancy)
- [Filament 5 — charts](https://filamentphp.com/docs/5.x/widgets/charts)
- [Filament 5 — stats overview](https://filamentphp.com/docs/5.x/widgets/stats-overview)
- [Filament 5 — custom theme](https://filamentphp.com/docs/5.x/styling/overview)
- [Filament 5 — dark mode](https://filamentphp.com/docs/5.x/styling/overview#dark-mode)
- [Filament 5 — CSS hooks](https://filamentphp.com/docs/5.x/styling/css-hooks)
- [Filament 5 — export action](https://filamentphp.com/docs/5.x/actions/export)
- [Livewire 4](https://livewire.laravel.com/docs/4.x)
- [Filament Impersonate](https://packagist.org/packages/stechstudio/filament-impersonate)
- [Tailwind CSS 4](https://tailwindcss.com/docs)
- [Pest](https://pestphp.com/docs)
- [Larastan](https://github.com/larastan/larastan)

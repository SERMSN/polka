@extends('layouts.landing')

@section('title', 'myPolka — считайте прибыль, а не оборот')

@section('content')
    <div class="landing-wrap">
        <section class="hero">
            <div class="hero-glow"></div>
            <div class="hero-glow-b"></div>

            <div class="hero-left">
                <div class="eyebrow-pill">
                    <span class="dot dot-ozon"></span>
                    <span class="dot dot-wb"></span>
                    Аналитика для продавцов Ozon и Wildberries
                </div>

                <h1>Считайте <em>прибыль</em>,<br>а не оборот</h1>

                <p class="hero-lede">
                    Подключите кабинеты Ozon и WB — и увидите реальную маржу по каждому SKU:
                    с комиссиями, логистикой, рекламой, возвратами и налогами. В одном окне,
                    с обновлением каждые 30 минут.
                </p>

                <div class="hero-cta">
                    <a class="btn btn-primary" href="{{ route('register') }}">Подключить магазин
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                    <a class="btn btn-ghost" href="{{ route('demo') }}">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M10 8.5l6 3.5-6 3.5z" fill="currentColor" stroke="none"/></svg>
                        Демо-кабинет
                    </a>
                </div>

                <div class="hero-micro">
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>14 дней бесплатно</span>
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Ключи только на чтение</span>
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Карта не нужна</span>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="window">
                    <div class="window-top">
                        <div style="display:flex;align-items:center;gap:10px">
                            <span class="brand-mark" style="width:22px;height:22px;border-radius:7px">
                                <svg viewBox="0 0 30 30" fill="none"><rect x="7" y="8" width="16" height="5" rx="2" fill="var(--card)"/><rect x="7" y="16" width="10" height="5" rx="2" fill="var(--card)" opacity=".55"/></svg>
                            </span>
                            <div class="window-tabs">
                                <span class="on">Обзор</span><span>Товары</span><span>Реклама</span><span>Остатки</span>
                            </div>
                        </div>
                        <div class="window-pills">
                            <span class="pill"><span class="dot dot-ozon"></span><span class="dot dot-wb"></span>Все магазины</span>
                            <span class="pill">1–30 ноя</span>
                        </div>
                    </div>
                    <div class="window-body">
                        <div class="kpi-row">
                            <div>
                                <div class="kpi-label">Выручка за ноябрь</div>
                                <div class="kpi-value">3 842 900 <small>₽</small></div>
                            </div>
                            <div style="text-align:right;padding-top:4px">
                                <span class="delta up">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 15l6-6 6 6"/></svg>
                                    12,4%
                                </span>
                                <div style="font-size:11.5px;color:var(--faint);margin-top:6px">к октябрю</div>
                            </div>
                        </div>

                        <div class="chart-wrap">
                            <svg viewBox="0 0 608 196" width="100%" height="196" preserveAspectRatio="none">
                                <defs>
                                    <linearGradient id="heroArea" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stop-color="#4F46E5" stop-opacity=".18"/>
                                        <stop offset="100%" stop-color="#4F46E5" stop-opacity="0"/>
                                    </linearGradient>
                                </defs>
                                <path d="M0 170 C40 165 60 158 90 160 S140 145 180 142 S230 128 270 132 S320 110 360 106 S410 92 450 88 S510 68 560 54 S590 42 608 34 L608 196 L0 196 Z" fill="url(#heroArea)"/>
                                <path d="M0 170 C40 165 60 158 90 160 S140 145 180 142 S230 128 270 132 S320 110 360 106 S410 92 450 88 S510 68 560 54 S590 42 608 34" fill="none" stroke="#4F46E5" stroke-width="2.4" stroke-linecap="round"/>
                            </svg>
                            <div class="chart-axis"><span>1 ноя</span><span>8 ноя</span><span>15 ноя</span><span>22 ноя</span><span>30 ноя</span></div>
                        </div>

                        <div class="window-stats">
                            <div class="window-stat"><div class="l">Заказы</div><div class="v">3 418</div><div class="d" style="color:var(--green)">+8,1%</div></div>
                            <div class="window-stat"><div class="l">Маржинальность</div><div class="v">18,2%</div><div class="d" style="color:var(--red)">−1,4 п.п.</div></div>
                            <div class="window-stat"><div class="l">ДРР</div><div class="v">7,4%</div><div class="d" style="color:var(--green)">−2,0 п.п.</div></div>
                            <div class="window-stat"><div class="l">Выкуп</div><div class="v">92,4%</div><div class="d" style="color:var(--green)">+1,1 п.п.</div></div>
                        </div>
                    </div>
                    <div class="window-status">
                        <span class="status-dot"></span>
                        <span><strong>Ozon и WB синхронизированы</strong> · 3 магазина · обновлено 2 минуты назад</span>
                        <span style="margin-left:auto;color:var(--indigo);font-weight:600">Настроить →</span>
                    </div>
                </div>

                <div class="float-profit">
                    <div class="l">Чистая прибыль</div>
                    <div class="v">612 400 <small style="font-size:15px;color:var(--faint)">₽</small></div>
                    <div class="r">
                        <span class="delta up" style="font-size:11px">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 15l6-6 6 6"/></svg>4,1%
                        </span>
                        <span class="t">после всех расходов</span>
                    </div>
                </div>
            </div>
        </section>
    </div>

    <div class="trust-strip">
        <div class="landing-wrap">
            <div class="trust-grid">
                <div class="trust-item"><div class="v">2</div><div class="l">маркетплейса: Ozon и WB в одной аналитике</div></div>
                <div class="trust-item"><div class="v">8</div><div class="l">разделов — от сводки до сверок и отчётов</div></div>
                <div class="trust-item"><div class="v">90<span> дней</span></div><div class="l">глубина истории по ценам и метрикам</div></div>
                <div class="trust-item"><div class="v">30<span> мин</span></div><div class="l">частота синхронизации данных</div></div>
            </div>
        </div>
    </div>

    <div class="landing-wrap">
        <section class="section" id="features">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Возможности</div>
                    <h2>Всё, чтобы видеть прибыль и принимать решения</h2>
                    <p class="section-lede">Не дашборд ради дашборда: каждый экран отвечает на вопрос «что делать дальше» — поднять цену, докупить товар, выключить кампанию или ответить покупателю.</p>
                </div>
                <div class="section-side">
                    <div class="big">2 маркетплейса · 1 подписка</div>
                    <div class="small">Ozon и Wildberries в общей аналитике</div>
                </div>
            </div>

            <div class="bento">
                @foreach ($features as $feature)
                    <article class="bento-card bento-card--{{ $feature['size'] }}">
                        <div class="bento-body">
                            <h3>{{ $feature['title'] }}</h3>
                            <p>{{ $feature['text'] }}</p>
                            <div class="bento-tags">
                                @foreach ($feature['points'] as $point)
                                    <span>{{ $point }}</span>
                                @endforeach
                            </div>
                        </div>

                        @if (! empty($feature['image']))
                            <div class="bento-shot">
                                <img src="{{ $feature['image'] }}" alt="{{ $feature['title'] }} в «Полке»" loading="lazy">
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <section class="section" id="how">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Как это работает</div>
                    <h2>Три шага до первой прибыли по SKU</h2>
                </div>
                <div class="section-side">
                    <div class="big">2 минуты</div>
                    <div class="small">на подключение кабинета</div>
                </div>
            </div>

            <div class="how-grid">
                <div class="how-card">
                    <div class="how-num">1</div>
                    <div class="how-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M9 12l2 2 4-4"/><path d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <h3>Подключаете кабинет</h3>
                    <p>Вставляете Client-Id и Api-Key Ozon — сервис проверяет доступ и показывает статус. WB подключается в бета-режиме.</p>
                </div>
                <div class="how-card">
                    <div class="how-num">2</div>
                    <div class="how-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M21 12a9 9 0 01-9 9 9 9 0 01-7.4-3.9"/><path d="M3 12a9 9 0 019-9 9 9 0 017.4 3.9"/><path d="M21 3v5h-5"/><path d="M3 21v-5h5"/></svg>
                    </div>
                    <h3>Сервис собирает данные</h3>
                    <p>Синхронизация каждые 30 минут, webhooks на заказы, остатки и цены, ручной запуск и backfill истории за 90 дней.</p>
                </div>
                <div class="how-card">
                    <div class="how-num">3</div>
                    <div class="how-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M4 19V5"/><path d="M4 19h16"/><path d="M8 15l3-4 3 2 5-6"/></svg>
                    </div>
                    <h3>Принимаете решения</h3>
                    <p>Видите прибыль по каждому SKU, проблемные кампании, остатки на исходе, отзывы без ответа и расхождения со сверкой.</p>
                </div>
            </div>
        </section>

        <section class="section" id="calculator">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Юнит-экономика</div>
                    <h2>Сколько вы зарабатываете на одной кружке?</h2>
                    <p class="section-lede">Пример расчёта по одному SKU: прибыль, маржа и точка безубыточности. В сервисе так считается по каждому вашему товару — с вашими комиссиями, логистикой и рекламой.</p>
                </div>
            </div>
            <div class="calculator">
                <div class="calc-card">
                    <div class="calc-title">Параметры товара</div>
                    <div class="calc-sub">на 1 единицу</div>
                    <div class="calc-row"><span class="calc-label">Цена продажи</span><span class="calc-value">1 075 ₽</span></div>
                    <div class="bar"><i style="width:68%"></i></div>
                    <div class="calc-row"><span class="calc-label">Себестоимость</span><span class="calc-value">358 ₽</span></div>
                    <div class="bar"><i style="width:33%;background:var(--green)"></i></div>
                    <div class="calc-row"><span class="calc-label">Комиссия маркетплейса</span><span class="calc-value">15%</span></div>
                    <div class="calc-row"><span class="calc-label">Логистика</span><span class="calc-value">80 ₽</span></div>
                    <div class="calc-row"><span class="calc-label">Реклама, ДРР</span><span class="calc-value">8,2%</span></div>
                    <div class="calc-row"><span class="calc-label">Возвраты и налог</span><span class="calc-value">9%</span></div>
                </div>
                <div class="calc-card">
                    <div class="calc-title">Прибыль с единицы</div>
                    <div class="calc-total">
                        <div class="l">После всех расходов</div>
                        <div class="v">276 ₽</div>
                        <div class="d">маржа 25,7% · 181 020 ₽ в месяц</div>
                    </div>
                    <div class="calc-row"><span class="calc-label">Точка безубыточности</span><span class="calc-value">544 шт / мес</span></div>
                    <div class="bar"><i style="width:45%;background:var(--green)"></i></div>
                    <div class="calc-row"><span class="calc-label">Осталось до плана</span><span class="calc-value">656 шт</span></div>
                    <div style="margin-top:16px;padding:12px 14px;border-radius:12px;background:var(--indigo-soft);color:var(--ink2);font-size:12px;line-height:1.45">
                        Больше всего в цене — себестоимость: 358 ₽ (33%). Снижение на 10% даст +36 ₽ к прибыли.
                    </div>
                </div>
            </div>
        </section>

        <section class="section" id="security">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Данные под защитой</div>
                    <h2>Ключи, доступы и данные — под контролем</h2>
                    <p class="section-lede">Сервис подключается к кабинету только на чтение и не может изменить цены, остатки или заказы.</p>
                </div>
            </div>
            <div class="security-grid">
                <div class="security-item">
                    <div class="security-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="4" y="10" width="16" height="10" rx="3"/><path d="M8 10V7a4 4 0 118 0v3"/></svg>
                    </div>
                    <h3>Только чтение</h3>
                    <p>API-ключи используются для чтения данных. Изменить что-то в кабинете через сервис нельзя.</p>
                </div>
                <div class="security-item">
                    <div class="security-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 3l7 3v6c0 4.4-3 7.6-7 9-4-1.4-7-4.6-7-9V6l7-3z"/><path d="M9.5 12l1.8 1.8 3.4-3.6"/></svg>
                    </div>
                    <h3>Шифрование</h3>
                    <p>Ключи хранятся в зашифрованном виде. В интерфейсе видно только последние 4 символа.</p>
                </div>
                <div class="security-item">
                    <div class="security-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01"/></svg>
                    </div>
                    <h3>Изоляция кабинетов</h3>
                    <p>Каждый кабинет видит только свои данные. Роли ограничивают доступ сотрудников.</p>
                </div>
                <div class="security-item">
                    <div class="security-icon">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"><path d="M12 3v12"/><path d="M8 11l4 4 4-4"/><path d="M4 20h16"/></svg>
                    </div>
                    <h3>Экспорт данных</h3>
                    <p>Отчёты по заказам, товарам и финансам выгружаются в CSV в любой момент.</p>
                </div>
            </div>
        </section>

        <section class="section" id="pricing">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Тарифы</div>
                    <h2>Один сервис вместо пяти таблиц</h2>
                    <p class="section-lede">14 дней бесплатно, без карты. Подключение Ozon и WB — в любом тарифе.</p>
                </div>
                <div class="section-side"><div class="big">−20% при оплате за год</div><div class="small">цены указаны в рублях</div></div>
            </div>
            <div class="pricing-grid">
                @foreach ($plans as $plan)
                    <article class="plan {{ $plan->code === 'growth' ? 'featured' : '' }}">
                        @if ($plan->code === 'growth')
                            <span class="plan-badge">Популярный</span>
                        @endif
                        <h3>{{ $plan->name }}</h3>
                        <p class="desc">{{ $plan->description }}</p>
                        <div class="price">{{ $formatMoney($plan->price_monthly) }} <small>/ мес</small></div>
                        <div class="yearly">или {{ $formatMoney($plan->price_yearly) }} при оплате за год</div>
                        <ul>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>{{ number_format($plan->limit('skus'), 0, ',', ' ') }} SKU</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>{{ $plan->limit('accounts') }} {{ trans_choice('магазин|магазина|магазинов', $plan->limit('accounts')) }}</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>{{ $plan->limit('users') }} {{ trans_choice('пользователь|пользователя|пользователей', $plan->limit('users')) }}</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Аналитика, юнит-экономика, алерты</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Тёмная тема и экспорт CSV</li>
                        </ul>
                        <a class="btn {{ $plan->code === 'growth' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('register') }}">Начать бесплатно</a>
                    </article>
                @endforeach
            </div>
            <p class="pricing-note">Подписка окупается с +1% маржи: на обороте 1 млн ₽ это 10 000 ₽ в месяц — больше любого тарифа.</p>
        </section>

        <section class="section" id="faq">
            <div class="section-head">
                <div>
                    <div class="eyebrow">FAQ</div>
                    <h2>Частые вопросы</h2>
                </div>
            </div>
            <div class="faq-list">
                <details class="faq-item" open><summary>Нужны ли доступы к кабинетам Ozon и WB?<span>+</span></summary><p>Да, для сбора данных нужны API-ключи кабинета. Сервис запрашивает доступ только на чтение, ключи хранятся в зашифрованном виде и показываются в интерфейсе только последними четырьмя символами.</p></details>
                <details class="faq-item"><summary>Работает ли Wildberries?<span>+</span></summary><p>Ozon подключён полностью. Wildberries сейчас в бета-режиме: данные синхронизируются по той же модели, живые ключи подключаются по мере готовности интеграции.</p></details>
                <details class="faq-item"><summary>Как считается прибыль?<span>+</span></summary><p>Из выручки вычитаются себестоимость, комиссия, логистика, хранение, реклама, возвраты и налог. Все расчёты ведутся в копейках, без ошибок округления. Формулу видно в карточке товара — водопад «из чего состоит цена».</p></details>
                <details class="faq-item"><summary>Можно ли подключить несколько магазинов?<span>+</span></summary><p>Да. Один кабинет селлера может содержать несколько магазинов Ozon и WB. Роли владельца, администратора, менеджера, аналитика и бухгалтера ограничивают доступ сотрудников.</p></details>
                <details class="faq-item"><summary>Что можно выгрузить?<span>+</span></summary><p>CSV по заказам, товарам и финансам за выбранный период. XLSX-выгрузки и асинхронные отчёты — в следующем обновлении.</p></details>
            </div>
        </section>

        <section class="final-cta">
            <div>
                <h2>Попробуйте «Полку» на своих данных</h2>
                <p>14 дней бесплатно. Без карты. Ключи только на чтение.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('register') }}">Подключить магазин
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </section>
    </div>
@endsection

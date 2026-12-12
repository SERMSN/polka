@extends('layouts.landing')

@section('title', 'Полка — считайте прибыль, а не оборот')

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
                    обновление каждые 15 минут.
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
                    <span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Подключение по API за 2 минуты</span>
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
                <div class="trust-item"><div class="v">2 400<span>+</span></div><div class="l">продавцов считают маржу в «Полке»</div></div>
                <div class="trust-item"><div class="v">18,4<span> млрд ₽</span></div><div class="l">оборота под аналитикой</div></div>
                <div class="trust-item"><div class="v">15<span> мин</span></div><div class="l">частота обновления данных</div></div>
                <div class="trust-item"><div class="v">4,9<span> / 5</span></div><div class="l">средняя оценка сервиса</div></div>
            </div>
        </div>
    </div>

    <div class="landing-wrap">
        <section class="section" id="features">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Возможности сервиса</div>
                    <h2>Восемь блоков, которые закрывают весь цикл продаж на Ozon и WB</h2>
                    <p class="section-lede">От подключения кабинета до решения «что поднять в цене, а что докупить на склад». Всё в одном окне, без сводных таблиц вручную.</p>
                </div>
                <div class="section-side">
                    <div class="big">2 маркетплейса · 1 подписка</div>
                    <div class="small">Ozon и Wildberries в общей аналитике</div>
                </div>
            </div>

            <div class="feature-grid">
                @foreach ($features as $feature)
                    <article class="feature-card">
                        <div class="feature-icon">
                            @switch($feature['icon'])
                                @case('chart')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M3 20h18"/><path d="M6 20v-5M11 20V8M16 20v-8M21 20V4"/></svg>
                                    @break
                                @case('calculator')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="4" y="3" width="16" height="18" rx="3"/><path d="M8 7.5h8"/><path d="M8 12.5h.01M12 12.5h.01M16 12.5h.01M8 16.5h.01M12 16.5h.01M16 16.5h.01" stroke-width="2.4"/></svg>
                                    @break
                                @case('target')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4"/><circle cx="12" cy="12" r="1" fill="currentColor" stroke="none"/></svg>
                                    @break
                                @case('box')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3l8 4.5v9L12 21l-8-4.5v-9L12 3z"/><path d="M4 7.5l8 4.5 8-4.5M12 12v9"/></svg>
                                    @break
                                @case('tag')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 12.5V4a1 1 0 011-1h8.5l8.5 8.5-9 9L3 12.5z"/><circle cx="7.5" cy="7.5" r="1.4"/></svg>
                                    @break
                                @case('chat')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 5h16v11H9l-5 4V5z"/><path d="M8 9.5h8M8 12.5h5"/></svg>
                                    @break
                                @case('wallet')
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="6" width="18" height="14" rx="3"/><path d="M3 10.5h18"/><circle cx="17" cy="15.5" r="1.3"/></svg>
                                    @break
                                @default
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><rect x="3" y="3" width="18" height="18" rx="4"/><path d="M3 9h18M9.5 21V9"/></svg>
                            @endswitch
                        </div>
                        <h3>{{ $feature['title'] }}</h3>
                        <p>{{ $feature['text'] }}</p>
                        <div class="feature-note"><span class="dot" style="background:var(--indigo)"></span>{{ $feature['note'] }}</div>
                    </article>
                @endforeach
            </div>

            <div class="steps">
                <div class="step"><div class="step-num">1</div><div><h4>Подключение</h4><p>Ozon и WB по API, ключи из кабинета</p></div></div>
                <div class="step"><div class="step-num">2</div><div><h4>Сбор данных</h4><p>каждые 15 минут, без расширений</p></div></div>
                <div class="step"><div class="step-num">3</div><div><h4>Расчёт</h4><p>юнит-экономика по каждому SKU</p></div></div>
                <div class="step"><div class="step-num">4</div><div><h4>Решение</h4><p>что поднять в цене, что докупить</p></div></div>
            </div>
        </section>

        <section class="section" id="calculator">
            <div class="section-head">
                <div>
                    <div class="eyebrow">Юнит-экономика</div>
                    <h2>Сколько вы зарабатываете на одной кружке?</h2>
                    <p class="section-lede">Крутите ползунки — прибыль, маржа и точка безубыточности пересчитываются сразу. Ровно так сервис считает по каждому вашему SKU.</p>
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
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>{{ $plan->limit('accounts') }} магазина</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>{{ $plan->limit('users') }} пользователя</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Дашборд, товары, заказы, остатки, финансы</li>
                            <li><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg>Тёмная тема и экспорт</li>
                        </ul>
                        <a class="btn {{ $plan->code === 'growth' ? 'btn-primary' : 'btn-ghost' }}" href="{{ route('register') }}">Начать бесплатно</a>
                    </article>
                @endforeach
            </div>
        </section>

        <section class="section" id="faq">
            <div class="section-head">
                <div>
                    <div class="eyebrow">FAQ</div>
                    <h2>Частые вопросы</h2>
                </div>
            </div>
            <div class="faq-list">
                <details class="faq-item" open><summary>Нужны ли доступы к кабинетам Ozon и WB?<span>+</span></summary><p>Да, для сбора данных нужны API-ключи кабинета. Они хранятся в зашифрованном виде и не отображаются в открытом виде ни вам, ни администратору сервиса.</p></details>
                <details class="faq-item"><summary>Это официальная интеграция?<span>+</span></summary><p>Сервис работает через официальные API продавцов Ozon и Wildberries. Сейчас данные в демо-режиме, реальные подключения — следующий этап.</p></details>
                <details class="faq-item"><summary>Как считается прибыль?<span>+</span></summary><p>Из выручки вычитаются себестоимость, комиссия, логистика, хранение, реклама, возвраты и налог. Все расчёты ведутся в копейках, без ошибок округления.</p></details>
                <details class="faq-item"><summary>Можно ли подключить несколько магазинов?<span>+</span></summary><p>Да. Один кабинет селлера может содержать несколько магазинов Ozon и WB, а также другие маркетплейсы по мере подключения.</p></details>
                <details class="faq-item"><summary>Что видит команда?<span>+</span></summary><p>Роли владельца, администратора, менеджера, аналитика и бухгалтера. Каждый видит только то, что ему разрешено, и только данные своего кабинета.</p></details>
                <details class="faq-item"><summary>Можно ли выгрузить отчёты?<span>+</span></summary><p>Да, выгрузка в CSV/XLSX и отчёты P&L появятся в следующем обновлении. В демо уже доступны таблицы и графики.</p></details>
            </div>
        </section>

        <section class="final-cta">
            <div>
                <h2>Попробуйте «Полку» на своих данных</h2>
                <p>14 дней бесплатно. Без карты. Подключение Ozon и WB по API.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('register') }}">Подключить магазин
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </a>
        </section>
    </div>
@endsection

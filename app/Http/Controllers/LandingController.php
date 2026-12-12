<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Marketplace;
use App\Models\Plan;
use App\Models\Seller;
use App\Support\Money\Money;
use Illuminate\Contracts\View\View;

final class LandingController extends Controller
{
    public function __invoke(): View
    {
        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order')->get();
        $marketplaces = Marketplace::query()->where('is_active', true)->orderBy('sort_order')->get();
        $demoSeller = Seller::query()->where('is_demo', true)->first();

        return view('landing.index', [
            'plans' => $plans,
            'marketplaces' => $marketplaces,
            'demoSeller' => $demoSeller,
            'formatMoney' => Money::format(...),
            'features' => [
                [
                    'size' => 'wide',
                    'title' => 'Юнит-экономика',
                    'text' => 'Прибыль на единицу: комиссия, логистика, хранение, реклама, возвраты и налог. Водопад «из чего состоит цена», маржа, ROI, точка безубыточности и сценарии «что будет, если».',
                    'points' => ['водопад и структура цены', 'сценарии по цене и ДРР'],
                    'image' => '/img/landing/unit-economics.png',
                ],
                [
                    'size' => 'wide',
                    'title' => 'Сводная аналитика',
                    'text' => 'Выручка, заказы, средний чек и чистая прибыль по Ozon и WB в одном окне. Сравнение периодов, фильтры по каналу, топ товаров и структура выручки.',
                    'points' => ['оба маркетплейса вместе', 'периоды и каналы'],
                    'image' => '/img/landing/dashboard-crop.png',
                ],
                [
                    'size' => 'medium',
                    'title' => 'Реклама и ДРР',
                    'text' => 'Кампании с расходом, выручкой, ДРР, CTR и CPC за период. Видно, какая кампания съедает маржу.',
                    'points' => ['ДРР, CTR, CPC'],
                    'image' => '/img/landing/advertising.png',
                ],
                [
                    'size' => 'medium',
                    'title' => 'Цены и история',
                    'text' => 'История цен по каждому SKU: изменение за период, минимум и максимум, график и источник изменения.',
                    'points' => ['история за 90 дней'],
                    'image' => '/img/landing/prices.png',
                ],
                [
                    'size' => 'medium',
                    'title' => 'Отзывы и ответы',
                    'text' => 'Оценки, тексты и статусы. Отвечайте покупателям прямо в сервисе и следите за неотвеченными.',
                    'points' => ['ответы и статусы'],
                    'image' => '/img/landing/reviews.png',
                ],
                [
                    'size' => 'medium',
                    'title' => 'Остатки',
                    'text' => 'Сколько дней хватит товара, движения по складам и остатки по каждому магазину.',
                    'points' => ['дни запаса'],
                    'image' => '/img/landing/stocks.png',
                ],
                [
                    'size' => 'compact',
                    'title' => 'Алерты',
                    'text' => 'Сервис сам находит проблемы: низкий остаток, ошибки синхронизации, высокий ДРР, отзывы без ответа и резкое падение цены.',
                    'points' => ['автогенерация', 'закрытие в один клик'],
                ],
                [
                    'size' => 'compact',
                    'title' => 'Синхронизация и сверки',
                    'text' => 'Webhooks Ozon, ручной синк и backfill, история запусков и сверка данных с кабинетом. Плюс CSV-выгрузки по заказам, товарам и финансам.',
                    'points' => ['webhooks', 'сверки и CSV'],
                ],
            ],
        ]);
    }
}

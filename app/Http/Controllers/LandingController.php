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
                ['icon' => 'chart', 'title' => 'Сводная аналитика', 'text' => 'Выручка, заказы, средний чек и выкуп — по Ozon и WB в одном дашборде. Сравнение периодов и магазинов.', 'note' => 'оба маркетплейса вместе'],
                ['icon' => 'calculator', 'title' => 'Юнит-экономика', 'text' => 'Прибыль на единицу с комиссией, логистикой, хранением, рекламой, возвратами и налогом.', 'note' => 'до налога и после'],
                ['icon' => 'target', 'title' => 'Реклама и ДРР', 'text' => 'Расход, ДРР, CTR, CPM и CPC по кампаниям. Видно, какие кампании съедают маржу.', 'note' => 'автоправила по порогу ДРР'],
                ['icon' => 'box', 'title' => 'Остатки и поставки', 'text' => 'Прогноз, на сколько дней хватит товара, оборачиваемость и план поставок.', 'note' => 'прогноз спроса на 30 дней'],
                ['icon' => 'tag', 'title' => 'Цены и конкуренты', 'text' => 'Мониторинг цен и позиций в поиске, история изменений и пересчёт маржи.', 'note' => 'история цен за 90 дней'],
                ['icon' => 'chat', 'title' => 'Отзывы и вопросы', 'text' => 'Отзывы и вопросы с двух площадок в одном списке, тональность и шаблоны ответов.', 'note' => 'без переходов в кабинеты'],
                ['icon' => 'wallet', 'title' => 'Финансы и отчёты', 'text' => 'Отчёт о реализации, сверка начислений, выплаты и налоги. P&L по магазину.', 'note' => 'сверка с кабинетом'],
                ['icon' => 'card', 'title' => 'Карточки и SEO', 'text' => 'Ключевые запросы, заполненность характеристик и подсказки, почему карточка не продаётся.', 'note' => 'индекс готовности карточки'],
            ],
        ]);
    }
}

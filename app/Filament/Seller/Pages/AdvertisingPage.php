<?php

declare(strict_types=1);

namespace App\Filament\Seller\Pages;

use App\Models\AdCampaign;
use App\Models\AdCampaignStat;
use App\Support\Filters\PeriodFilter;
use App\Support\Money\Money;
use App\Support\Navigation\PolkaIcons;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

final class AdvertisingPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Реклама';

    protected static ?string $navigationLabel = 'Реклама';

    protected static ?string $slug = 'advertising';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.seller.advertising';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return PolkaIcons::advertising();
    }

    public function table(Table $table): Table
    {
        $filter = PeriodFilter::fromRequest();
        $since = $filter->from->toDateString();
        $until = $filter->to->toDateString();

        return $table
            ->query(
                AdCampaign::query()
                    ->with(['account'])
                    ->withSum(['stats as spend_30' => fn ($query) => $query->whereBetween('date', [$since, $until])], 'spend')
                    ->withSum(['stats as revenue_30' => fn ($query) => $query->whereBetween('date', [$since, $until])], 'revenue')
                    ->withSum(['stats as impressions_30' => fn ($query) => $query->whereBetween('date', [$since, $until])], 'impressions')
                    ->withSum(['stats as clicks_30' => fn ($query) => $query->whereBetween('date', [$since, $until])], 'clicks')
                    ->withSum(['stats as orders_30' => fn ($query) => $query->whereBetween('date', [$since, $until])], 'orders_count')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Кампания')
                    ->searchable()
                    ->description(fn (AdCampaign $campaign): string => (string) $campaign->account?->name),
                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'active' => 'Активна',
                        'paused' => 'Пауза',
                        default => $state,
                    })
                    ->color(fn (string $state): string => $state === 'active' ? 'success' : 'gray'),
                TextColumn::make('spend_30')
                    ->label('Расход')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                TextColumn::make('revenue_30')
                    ->label('Выручка')
                    ->alignEnd()
                    ->formatStateUsing(fn ($state): string => Money::format((int) $state)),
                TextColumn::make('drr')
                    ->label('ДРР')
                    ->alignEnd()
                    ->getStateUsing(fn (AdCampaign $campaign): string => $this->percent((int) $campaign->spend_30, (int) $campaign->revenue_30))
                    ->color(fn (AdCampaign $campaign): string => $this->drrValue($campaign) > 25 ? 'danger' : 'success'),
                TextColumn::make('ctr')
                    ->label('CTR')
                    ->alignEnd()
                    ->getStateUsing(fn (AdCampaign $campaign): string => $this->percent((int) $campaign->clicks_30, (int) $campaign->impressions_30))
                    ->toggleable(),
                TextColumn::make('cpc')
                    ->label('CPC')
                    ->alignEnd()
                    ->getStateUsing(fn (AdCampaign $campaign): string => Money::format($this->safeDivide((int) $campaign->spend_30, (int) $campaign->clicks_30)))
                    ->toggleable(),
                TextColumn::make('orders_30')
                    ->label('Заказы')
                    ->alignEnd()
                    ->getStateUsing(fn (AdCampaign $campaign): string => number_format((int) $campaign->orders_30, 0, ',', ' '))
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('name')
            ->paginated(false)
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(['active' => 'Активна', 'paused' => 'Пауза']),
                SelectFilter::make('type')
                    ->label('Тип')
                    ->options(['search' => 'Поиск', 'auto' => 'Автоматическая', 'banner' => 'Баннеры']),
            ])
            ->actions([
                Action::make('details')
                    ->label('Детали')
                    ->icon('heroicon-o-chart-bar')
                    ->modalHeading('Динамика кампании')
                    ->modalSubmitAction(false)
                    ->modalContent(fn (AdCampaign $campaign) => view('filament.seller.advertising-details', [
                        'campaign' => $campaign,
                        'stats' => $campaign->stats()->orderBy('date')->get(),
                    ])),
            ]);
    }

    public function drrValue(AdCampaign $campaign): float
    {
        $revenue = (int) $campaign->revenue_30;

        return $revenue > 0 ? round((int) $campaign->spend_30 / $revenue * 100, 1) : 0.0;
    }

    public function percent(int $part, int $total): string
    {
        if ($total <= 0) {
            return '—';
        }

        return number_format($part / $total * 100, 1, ',', ' ').'%';
    }

    public function safeDivide(int $part, int $total): int
    {
        return $total > 0 ? (int) round($part / $total) : 0;
    }

    /**
     * @return array<string, int>
     */
    protected function getViewData(): array
    {
        $filter = PeriodFilter::fromRequest();
        $range = [$filter->from->toDateString(), $filter->to->toDateString()];

        $spend = (int) AdCampaignStat::query()->whereBetween('date', $range)->sum('spend');
        $revenue = (int) AdCampaignStat::query()->whereBetween('date', $range)->sum('revenue');

        $topCampaigns = AdCampaign::query()
            ->with('account')
            ->withSum(['stats as spend_period' => fn ($query) => $query->whereBetween('date', $range)], 'spend')
            ->withSum(['stats as revenue_period' => fn ($query) => $query->whereBetween('date', $range)], 'revenue')
            ->orderByDesc('spend_period')
            ->limit(3)
            ->get()
            ->map(function (AdCampaign $campaign): array {
                $campaignSpend = (int) $campaign->spend_period;
                $campaignRevenue = (int) $campaign->revenue_period;

                return [
                    'name' => (string) $campaign->name,
                    'account' => (string) ($campaign->account?->name ?? ''),
                    'spend' => $campaignSpend,
                    'drr' => $campaignRevenue > 0 ? round($campaignSpend / $campaignRevenue * 100, 1) : 0.0,
                ];
            })
            ->all();

        return [
            'topCampaigns' => $topCampaigns,
            'totalSpend' => $spend,
            'totalRevenue' => $revenue,
            'totalDrr' => $revenue > 0 ? (int) round($spend / $revenue * 100) : 0,
            'activeCampaigns' => AdCampaign::query()->where('status', 'active')->count(),
            'periodLabel' => mb_strtolower($filter->label()),
        ];
    }
}

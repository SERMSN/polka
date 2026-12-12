<x-filament-widgets::widget>
<div class="polka-card">
    <div class="polka-card-head">
        <div>
            <div class="polka-card-title">Топ товаров по выручке</div>
            <div class="polka-card-sub">за выбранный период</div>
        </div>
        <a class="polka-link" href="{{ url('/seller/'.(filament()->getTenant()?->public_id).'/products') }}">Все товары →</a>
    </div>

    <div class="polka-table-wrap">
        <table class="polka-table">
            <thead>
                <tr>
                    <th>Товар</th>
                    <th class="polka-right">Продажи</th>
                    <th class="polka-right">Выручка</th>
                    <th class="polka-right">Маржа</th>
                    <th class="polka-right">Остаток</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($products as $row)
                    <tr>
                        <td>
                            <div class="polka-product">
                                <div class="polka-thumb">{{ mb_substr($row['product']?->name ?? '—', 0, 1) }}</div>
                                <div>
                                    <div class="polka-product-name">{{ $row['product']?->name ?? 'Товар удалён' }}</div>
                                    <div class="polka-product-meta">
                                        {{ $row['product']?->marketplace?->name }} · {{ $row['product']?->external_sku }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td class="polka-right polka-num">{{ number_format($row['units'], 0, ',', ' ') }}</td>
                        <td class="polka-right polka-num polka-strong">{{ $formatMoney($row['revenue']) }}</td>
                        <td class="polka-right polka-num {{ ($row['margin'] ?? 0) >= 20 ? 'polka-success-text' : 'polka-warning-text' }}">
                            {{ $row['margin'] !== null ? number_format($row['margin'], 1, ',', ' ').'%' : '—' }}
                        </td>
                        <td class="polka-right polka-num">{{ number_format($row['stock'], 0, ',', ' ') }} шт.</td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="polka-empty">Пока нет продаж за выбранный период.</div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
</x-filament-widgets::widget>

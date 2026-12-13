@php
    $tenant = filament()->getTenant();
    $route = request()->route()?->getName() ?? '';
    $section = $section ?? match (true) {
        str_contains($route, 'finance') => 'finance',
        str_contains($route, 'stocks') => 'stocks',
        str_contains($route, 'products') => 'products',
        default => null,
    };
    $insights = $tenant instanceof \App\Models\Seller && $section !== null
        ? app(\App\Support\Ui\SectionInsights::class)->for($section, $tenant, \App\Support\Filters\PeriodFilter::fromRequest())
        : null;
@endphp

@if ($insights)
    <div class="insights">
        <div class="insight-cards">
            @foreach ($insights['cards'] as $card)
                <div class="insight-card">
                    <div class="insight-label">{{ $card['label'] }}</div>
                    <div @class([
                        'insight-value',
                        'insight-value--green' => $card['tone'] === 'green',
                        'insight-value--amber' => $card['tone'] === 'amber',
                        'insight-value--red' => $card['tone'] === 'red',
                    ])>{{ $card['value'] }}</div>
                    <div class="insight-hint">{{ $card['hint'] }}</div>
                </div>
            @endforeach
        </div>

        <div class="insight-donut-card">
            <div class="insight-donut-head">
                <span>{{ $insights['donut']['title'] }}</span>
                <span class="insight-donut-total">{{ $insights['donut']['total'] }}</span>
            </div>

            @if (! empty($insights['donut']['segments']))
                @php($acc = 0.0)
                @php($stops = [])
                @foreach ($insights['donut']['segments'] as $segment)
                    @php($from = $acc)
                    @php($acc += $segment['percent'])
                    @php($stops[] = $segment['color'].' '.$from.'% '.$acc.'%')
                @endforeach

                <div class="insight-donut" style="background: conic-gradient({{ implode(', ', $stops) }})">
                    <span>{{ $insights['donut']['total'] }}</span>
                </div>

                <div class="insight-legend">
                    @foreach ($insights['donut']['segments'] as $segment)
                        <div class="insight-legend-row">
                            <i style="background: {{ $segment['color'] }}"></i>
                            <span class="nm">{{ $segment['label'] }}</span>
                            <span class="pc">{{ number_format($segment['percent'], 1, ',', ' ') }}%</span>
                            <span class="vl">{{ $segment['value'] }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
@endif

<x-filament-widgets::widget>
<div class="polka-card polka-attention">
    <div class="polka-card-head">
        <div>
            <div class="polka-card-title">Требует внимания <span class="polka-danger-text">{{ count($alerts) }}</span></div>
            <div class="polka-card-sub">автоматические проверки</div>
        </div>
        <a class="polka-link" href="{{ url('/seller/'.(filament()->getTenant()?->public_id).'/stocks') }}">Все →</a>
    </div>

    @forelse ($alerts as $alert)
        <div class="polka-attention-item">
            <div class="polka-attention-icon polka-attention-icon--{{ $alert->severity->value }}">
                @if ($alert->type->value === 'sync_error')
                    <x-heroicon-o-exclamation-triangle class="polka-icon" />
                @elseif ($alert->type->value === 'ad_drr')
                    <x-heroicon-o-megaphone class="polka-icon" />
                @elseif ($alert->type->value === 'review_unanswered')
                    <x-heroicon-o-chat-bubble-left-right class="polka-icon" />
                @else
                    <x-heroicon-o-cube class="polka-icon" />
                @endif
            </div>
            <div class="polka-attention-body">
                <div class="polka-attention-title">{{ $alert->title }}</div>
                <div class="polka-attention-text">{{ $alert->description }}</div>
                @if ($alert->action_url)
                    <a class="polka-attention-action" href="{{ $alert->action_url }}">Открыть →</a>
                @endif
            </div>
        </div>
    @empty
        <div class="polka-empty">Новых сигналов нет — всё под контролем.</div>
    @endforelse
</div>
</x-filament-widgets::widget>

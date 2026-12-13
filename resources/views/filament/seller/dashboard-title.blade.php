<div class="pdash-title-row">
    <div class="pdash-head-left">
        <div class="pdash-eyebrow">{{ $today }}</div>
        <h1>Добрый день, {{ $userName }}</h1>
        <div class="pdash-title-sub">{{ $accountsCount }} {{ trans_choice('магазин|магазина|магазинов', $accountsCount) }} · <i class="mk-dot mk-dot--ozon"></i>Ozon <i class="mk-dot mk-dot--wb"></i>WB · синхронизация {{ $updatedAt }}</div>
    </div>
    <div class="pdash-title-status">
        <span class="pdash-pill"><span class="pdash-dot pdash-dot--green"></span>Данные актуальны</span>
    </div>
</div>

<header class="landing-nav">
    <div style="display:flex;align-items:center">
        <a class="brand" href="{{ route('landing') }}" aria-label="myPolka — на главную">
            <span class="brand-mark">
                <svg viewBox="0 0 30 30" fill="none" aria-hidden="true">
                    <path d="M8 21.5V13.8a3.4 3.4 0 0 1 6.8 0V21.5M14.8 13.8a3.4 3.4 0 0 1 6.8 0V21.5" stroke="currentColor" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <rect x="7.4" y="24" width="15.2" height="2.3" rx="1.15" fill="var(--indigo)"/>
                </svg>
            </span>
            <span><span class="brand-my">my</span>Polka<span class="brand-dot">.</span></span>
        </a>
        <nav class="nav-links" aria-label="Основная навигация">
            <a href="#features">Возможности</a>
            <a href="#calculator">Юнит-экономика</a>
            <a href="#pricing">Тарифы</a>
            <a href="#faq">FAQ</a>
        </nav>
    </div>
    <div class="nav-right">
        <button class="theme-toggle" type="button" data-theme-toggle aria-label="Переключить тему">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round">
                <path d="M21 12.8A9 9 0 1111.2 3a7 7 0 009.8 9.8z"/>
            </svg>
        </button>
        <a class="nav-login" href="{{ route('demo') }}">Демо</a>
        <a class="nav-login" href="{{ url('/seller/login') }}">Войти</a>
        <a class="nav-cta" href="{{ route('register') }}">Подключить магазин
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </a>
    </div>
</header>

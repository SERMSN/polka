<div class="pdash-side-brand pdash-side-brand--word">
    
    <span class="pdash-side-brand-mark" aria-hidden="true">
    <svg width="30" height="30" viewBox="0 0 30 30">
        <rect class="pdash-logo-mark" width="30" height="30" rx="9" fill="#14161a"/>
        <path class="pdash-logo-stroke" d="M7.9 21.4V14.1a3.7 3.7 0 0 1 7.4 0V21.4M15.3 14.1a3.7 3.7 0 0 1 7.4 0V21.4" fill="none" stroke="#ffffff" stroke-width="3.1" stroke-linecap="round" stroke-linejoin="round"/>
        <rect class="pdash-logo-accent" x="7.6" y="24" width="15.4" height="2.4" rx="1.2" fill="#4f46e5"/>
    </svg>
</span>
    <div class="name"><em>my</em>Polka<b>.</b></div>
</div>

<script>
    (() => {
        const markReady = () => {
            if (document.documentElement.classList.contains('pdash-nav-collapsed-pre')) {
                document.body.classList.add('pdash-nav-collapsed');
                document.documentElement.classList.remove('pdash-nav-collapsed-pre');
            }

            document.documentElement.classList.add('pdash-nav-ready');
        };

        if (window.Alpine) {
            markReady();
        } else {
            document.addEventListener('alpine:initialized', markReady, { once: true });
        }
    })();
</script>

<script>
    (() => {
        let timer = null;

        const sync = () => {
            const sidebar = document.querySelector('.fi-sidebar');

            if (!sidebar) {
                return;
            }

            if (sidebar.classList.contains('fi-sidebar-open')) {
                clearTimeout(timer);
                document.body.classList.remove('pdash-nav-collapsed');
                return;
            }

            clearTimeout(timer);
            timer = setTimeout(() => document.body.classList.add('pdash-nav-collapsed'), 300);
        };

        const watch = () => {
            const sidebar = document.querySelector('.fi-sidebar');

            if (!sidebar || sidebar.dataset.pdashWatched === '1') {
                return;
            }

            sidebar.dataset.pdashWatched = '1';
            new MutationObserver(sync).observe(sidebar, { attributes: true, attributeFilter: ['class'] });
            sync();
        };

        document.addEventListener('alpine:initialized', watch);
        document.addEventListener('livewire:navigated', watch);
        watch();
    })();
</script>

<div class="pdash-side-brand">
    <svg width="30" height="30" viewBox="0 0 30 30" aria-hidden="true">
        <rect class="pdash-logo-mark" width="30" height="30" rx="9" fill="#14161a"/>
        <path class="pdash-logo-stroke" d="M8 21.5V13.8a3.4 3.4 0 0 1 6.8 0V21.5M14.8 13.8a3.4 3.4 0 0 1 6.8 0V21.5" fill="none" stroke="#ffffff" stroke-width="2.7" stroke-linecap="round" stroke-linejoin="round"/>
        <rect class="pdash-logo-accent" x="7.4" y="24" width="15.2" height="2.3" rx="1.15" fill="#4f46e5"/>
    </svg>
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

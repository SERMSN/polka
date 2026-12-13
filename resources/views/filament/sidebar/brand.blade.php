<div class="pdash-side-brand">
    <svg width="30" height="30" viewBox="0 0 30 30" aria-hidden="true">
        <rect class="pdash-logo-mark" width="30" height="30" rx="9" fill="#14161a"/>
        <rect class="pdash-logo-bar" x="7.5" y="8" width="15" height="4.6" rx="1.7" fill="#fff"/>
        <rect class="pdash-logo-bar pdash-logo-bar--muted" x="7.5" y="15.6" width="9.6" height="4.6" rx="1.7" fill="#fff" opacity=".5"/>
        <rect class="pdash-logo-accent" x="19.4" y="15.6" width="3.1" height="4.6" rx="1.5" fill="#4f46e5"/>
    </svg>
    <div class="name">полка<b>.</b></div>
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

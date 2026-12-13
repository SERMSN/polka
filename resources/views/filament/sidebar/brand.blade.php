<div class="pdash-side-brand pdash-side-brand--word">
    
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

<script>
    (() => {
        try {
            if (localStorage.getItem('filament:sidebar:desktop_open') === 'false') {
                document.documentElement.classList.add('pdash-nav-collapsed-pre');
            }
        } catch (error) {
            // localStorage может быть недоступен — ничего не делаем
        }
    })();
</script>

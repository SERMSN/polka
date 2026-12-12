const root = document.documentElement;
const savedTheme = localStorage.getItem('polka-theme');

if (savedTheme === 'dark' || (!savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    root.classList.add('dark');
}

document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const isDark = root.classList.toggle('dark');
        localStorage.setItem('polka-theme', isDark ? 'dark' : 'light');
    });
});

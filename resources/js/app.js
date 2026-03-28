import './bootstrap';

const THEME_KEY = 'aion-theme';

function applyStoredTheme() {
    const root = document.documentElement;
    const stored = localStorage.getItem(THEME_KEY);
    if (stored === 'dark') {
        root.classList.add('dark');
        return;
    }
    if (stored === 'light') {
        root.classList.remove('dark');
        return;
    }
    if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
        root.classList.add('dark');
    } else {
        root.classList.remove('dark');
    }
}

function bindThemeToggle() {
    const btn = document.getElementById('aion-theme-toggle');
    if (!btn) {
        return;
    }
    btn.addEventListener('click', () => {
        const root = document.documentElement;
        const nextDark = !root.classList.contains('dark');
        root.classList.toggle('dark', nextDark);
        localStorage.setItem(THEME_KEY, nextDark ? 'dark' : 'light');
    });
}

document.addEventListener('DOMContentLoaded', () => {
    applyStoredTheme();
    bindThemeToggle();
});

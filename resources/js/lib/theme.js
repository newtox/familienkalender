const media = window.matchMedia('(prefers-color-scheme: dark)');
let current = { theme: 'system', accent: 'blue' };

function read(key, fallback) {
    try {
        return localStorage.getItem(key) ?? fallback;
    } catch {
        return fallback;
    }
}

function write(key, value) {
    try {
        localStorage.setItem(key, value);
    } catch {}
}

function paint() {
    const dark = current.theme === 'dark' || (current.theme === 'system' && media.matches);
    const root = document.documentElement;
    root.classList.toggle('dark', dark);
    root.dataset.accent = current.accent;
    document.querySelectorAll('meta[name="theme-color"]').forEach((meta) => meta.setAttribute('content', dark ? '#020617' : '#ffffff'));
}

export function applyTheme(theme, accent) {
    current = {
        theme: theme ?? read('fk:theme', 'system'),
        accent: accent ?? read('fk:accent', 'blue'),
    };
    write('fk:theme', current.theme);
    write('fk:accent', current.accent);
    paint();
}

media.addEventListener('change', () => current.theme === 'system' && paint());

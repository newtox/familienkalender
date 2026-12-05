import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { applyTheme } from './lib/theme';
import toast from './components/toast';
import sheet from './components/sheet';
import calendar from './components/calendar';

function syncTheme() {
    const root = document.documentElement;
    applyTheme(root.dataset.theme || undefined, root.dataset.accent || undefined);
}

syncTheme();
document.addEventListener('livewire:navigated', syncTheme);
window.addEventListener('theme-changed', (event) => applyTheme(event.detail.theme, event.detail.accent));

Alpine.data('toast', toast);
Alpine.data('sheet', sheet);
Alpine.data('calendar', calendar);

Livewire.start();

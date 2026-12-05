import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';
import { applyTheme } from './lib/theme';
import toast from './components/toast';
import sheet from './components/sheet';
import calendar from './components/calendar';
import placeInput from './components/place-input';
import pushDevice from './components/push-device';
import miniCalendar from './components/mini-calendar';
import { mapsDirectionsUrl, mapsEmbedUrl, mapsSearchUrl } from './lib/google';

function syncTheme() {
    const root = document.documentElement;
    applyTheme(root.dataset.theme || undefined, root.dataset.accent || undefined);
}

syncTheme();
document.addEventListener('livewire:navigated', syncTheme);
window.addEventListener('theme-changed', (event) => {
    document.documentElement.dataset.theme = event.detail.theme;
    document.documentElement.dataset.accent = event.detail.accent;
    applyTheme(event.detail.theme, event.detail.accent);
});

Alpine.data('toast', toast);
Alpine.data('sheet', sheet);
Alpine.data('calendar', calendar);
Alpine.data('placeInput', placeInput);
Alpine.data('pushDevice', pushDevice);
Alpine.data('miniCalendar', miniCalendar);

window.maps = { searchUrl: mapsSearchUrl, directionsUrl: mapsDirectionsUrl, embedUrl: mapsEmbedUrl };

Livewire.start();

if ('serviceWorker' in navigator && import.meta.env.PROD) {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
}

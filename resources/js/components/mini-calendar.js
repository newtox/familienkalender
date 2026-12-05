import { toDateString } from '../lib/dates';

function startOfMonth(date) {
    return new Date(date.getFullYear(), date.getMonth(), 1);
}

export default ({ locale, homeUrl, onHome }) => ({
    month: startOfMonth(new Date()),
    rangeStart: null,
    rangeEnd: null,
    today: toDateString(new Date()),

    init() {
        const param = new URLSearchParams(window.location.search).get('date');
        if (param) this.month = startOfMonth(new Date(`${param}T00:00:00`));
    },

    get title() {
        return new Intl.DateTimeFormat(locale, { month: 'long', year: 'numeric' }).format(this.month);
    },

    get weekdays() {
        const format = new Intl.DateTimeFormat(locale, { weekday: 'narrow' });
        return Array.from({ length: 7 }, (_, i) => format.format(new Date(2024, 0, 1 + i)));
    },

    get days() {
        const first = new Date(this.month);
        const offset = (first.getDay() + 6) % 7;
        const start = new Date(first.getFullYear(), first.getMonth(), 1 - offset);
        return Array.from({ length: 42 }, (_, i) => {
            const date = new Date(start.getFullYear(), start.getMonth(), start.getDate() + i);
            const key = toDateString(date);
            return {
                key,
                label: date.getDate(),
                outside: date.getMonth() !== this.month.getMonth(),
                today: key === this.today,
                inRange: this.rangeStart !== null && key >= this.rangeStart && key < this.rangeEnd,
            };
        });
    },

    shift(step) {
        this.month = new Date(this.month.getFullYear(), this.month.getMonth() + step, 1);
    },

    follow(detail) {
        const days = (new Date(`${detail.end}T00:00:00`) - new Date(`${detail.start}T00:00:00`)) / 86400000;
        this.rangeStart = days <= 7 ? detail.start : null;
        this.rangeEnd = days <= 7 ? detail.end : null;
        this.month = startOfMonth(new Date(`${detail.current}T00:00:00`));
    },

    pick(key) {
        if (onHome) {
            window.dispatchEvent(new CustomEvent('calendar-goto', { detail: { date: key } }));
            window.dispatchEvent(new CustomEvent('close-drawer'));
            return;
        }
        window.Livewire.navigate(`${homeUrl}?date=${key}`);
    },
});

import { formatRange, nextFullHour, parseLocal, toDateString } from '../lib/dates';

const VIEWS = ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'listAgenda'];

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

export default ({ locale, strings, routes }) => ({
    calendar: null,
    title: '',
    currentView: '',
    viewMenu: false,
    detail: null,
    reminder: null,
    confirming: false,
    touchStart: null,

    async init() {
        await import('temporal-polyfill/global');
        const [{ Calendar }, dayGrid, timeGrid, list, interaction, classicTheme, de, enGb] = await Promise.all([
            import('fullcalendar'),
            import('fullcalendar/daygrid'),
            import('fullcalendar/timegrid'),
            import('fullcalendar/list'),
            import('fullcalendar/interaction'),
            import('fullcalendar/themes/classic'),
            import('fullcalendar/locales/de'),
            import('fullcalendar/locales/en-gb'),
        ]);
        if (!this.$refs.calendar?.isConnected) return;

        const mobile = window.matchMedia('(max-width: 640px)').matches;
        const stored = localStorage.getItem('fk:view');
        const initialView = VIEWS.includes(stored) ? stored : mobile ? 'dayGridMonth' : 'timeGridWeek';
        const params = new URLSearchParams(window.location.search);
        const initialDate = /^\d{4}-\d{2}-\d{2}$/.test(params.get('date') ?? '') ? params.get('date') : undefined;
        const weekday = new Intl.DateTimeFormat(locale, { weekday: 'short' });
        const shortWeekday = (date) => weekday.format(date).replace('.', '').toUpperCase();

        this.calendar = new Calendar(this.$refs.calendar, {
            plugins: [dayGrid.default, timeGrid.default, list.default, interaction.default, classicTheme.default],
            initialView,
            initialDate,
            locales: [de.default, enGb.default],
            locale: locale === 'en' ? 'en-gb' : 'de',
            headerToolbar: false,
            height: '100%',
            firstDay: 1,
            nowIndicator: true,
            dayMaxEvents: true,
            navLinks: true,
            navLinkDayClick: (date) => this.changeView('timeGridDay', date),
            editable: true,
            selectable: true,
            selectMirror: true,
            longPressDelay: 400,
            scrollTime: '07:00:00',
            eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            slotHeaderFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            dayHeaderContent: (arg) => {
                if (arg.view.type.startsWith('list')) return true;
                const name = `<span class="fk-dh-weekday">${shortWeekday(arg.date)}</span>`;
                if (arg.view.type === 'dayGridMonth') return { html: name };
                return { html: `${name}<span class="fk-dh-day${arg.isToday ? ' is-today' : ''}">${arg.date.getDate()}</span>` };
            },
            dayCellTopContent: (arg) => ({ html: `<span class="fk-day-number${arg.isToday ? ' is-today' : ''}">${arg.dayNumberText.replace('.', '')}</span>` }),
            allDayText: strings.allDay,
            noEventsText: strings.noEvents,
            views: {
                listAgenda: { type: 'list', duration: { days: 31 }, titleFormat: { month: 'long', year: 'numeric' }, listDayFormat: { weekday: 'long', day: 'numeric', month: 'long' }, listDayAltFormat: false },
                dayGridMonth: mobile ? { displayEventTime: false } : {},
                timeGridWeek: mobile
                    ? { titleFormat: { month: 'short', year: 'numeric' }, dayHeaderFormat: { weekday: 'narrow', day: 'numeric' } }
                    : { dayHeaderFormat: { weekday: 'short', day: 'numeric' } },
                timeGridDay: { titleFormat: { weekday: mobile ? 'short' : 'long', day: 'numeric', month: 'long', year: 'numeric' } },
            },
            events: (info, success, failure) => this.fetchEvents(info).then(success, failure),
            datesSet: (info) => {
                this.title = info.view.title;
                this.currentView = info.view.type;
                window.dispatchEvent(
                    new CustomEvent('calendar-dates', {
                        detail: { start: toDateString(info.view.currentStart), end: toDateString(info.view.currentEnd), current: toDateString(this.calendar?.getDate() ?? info.view.currentStart) },
                    }),
                );
            },
            dateClick: (info) => {
                if (info.view.type === 'dayGridMonth') this.changeView('timeGridDay', info.date);
            },
            select: (info) => {
                this.calendar.unselect();
                if (info.view.type === 'dayGridMonth') return;
                this.openForm({ start: this.local(info.start), end: this.local(info.end), allDay: info.allDay });
            },
            eventClick: (info) => {
                info.jsEvent.preventDefault();
                this.showDetail(info.event);
            },
            eventDrop: (info) => this.persistMove(info),
            eventResize: (info) => this.persistMove(info),
        });

        this.calendar.render();

        if (params.get('new') === '1') this.openForm({ start: this.local(nextFullHour()) });
        if (params.has('new') || params.has('date')) window.history.replaceState({}, '', window.location.pathname);
    },

    goto(date) {
        this.calendar?.gotoDate(parseLocal(date));
    },

    destroy() {
        this.calendar?.destroy();
    },

    async fetchEvents(info) {
        const params = new URLSearchParams({ start: info.startStr, end: info.endStr });
        const response = await fetch(`${routes.events}?${params}`, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        if (response.status === 401 || response.status === 419) window.location.reload();
        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        return response.json();
    },

    async persistMove(info) {
        const response = await fetch(routes.move.replace('__ID__', info.event.extendedProps.event_id), {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify({ starts_at: info.event.startStr, ends_at: info.event.endStr || info.event.startStr, all_day: info.event.allDay }),
        });
        if (!response.ok) {
            info.revert();
            this.$dispatch('toast', { message: strings.moveFailed, type: 'error' });
            return;
        }
        this.refetch();
    },

    refetch() {
        this.calendar?.refetchEvents();
    },

    local(date) {
        const pad = (n) => String(n).padStart(2, '0');
        return `${toDateString(date)}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
    },

    defaultStart() {
        const now = new Date();
        const viewDate = this.calendar?.getDate();
        if (!viewDate || toDateString(viewDate) === toDateString(now) || this.currentView !== 'timeGridDay') {
            return this.local(nextFullHour(now));
        }
        return `${toDateString(viewDate)}T09:00`;
    },

    openForm(defaults) {
        this.detail = null;
        this.$wire.$dispatch('open-event-form', { defaults });
    },

    editDetail() {
        const event = this.detail;
        this.detail = null;
        this.$wire.$dispatch('open-event-form', { event });
    },

    showDetail(fcEvent) {
        this.confirming = false;
        this.detail = {
            ...fcEvent.extendedProps,
            title: fcEvent.title,
            start: fcEvent.startStr,
            end: fcEvent.endStr || fcEvent.startStr,
            allDay: fcEvent.allDay,
            color: fcEvent.extendedProps.color,
        };
        this.loadReminder();
    },

    async loadReminder() {
        this.reminder = null;
        const eventId = this.detail?.event_id;
        if (!eventId) return;
        const result = await this.$wire.reminderFor(eventId);
        if (this.detail?.event_id === eventId) this.reminder = result;
    },

    async saveReminder(value) {
        if (!this.detail) return;
        await this.$wire.setReminder(this.detail.event_id, value);
        this.reminder = { ...this.reminder, value };
    },

    showResult(result) {
        this.$dispatch('close-search');
        this.calendar.gotoDate(parseLocal(result.start));
        this.detail = { ...result.extendedProps, title: result.title, start: result.start, end: result.end, allDay: result.allDay, color: result.color };
        this.loadReminder();
    },

    async deleteDetail(scope) {
        const detail = this.detail;
        await this.$wire.deleteEvent(detail.event_id, scope, detail.occurrence_date);
        this.detail = null;
    },

    whenText() {
        if (!this.detail) return '';
        const start = parseLocal(this.detail.start);
        const end = parseLocal(this.detail.end) ?? start;
        return formatRange(start, end, this.detail.allDay, locale);
    },

    repeatText() {
        const d = this.detail;
        if (!d || !d.repeat || d.repeat === 'none') return '';
        let text = d.interval > 1 ? strings.everyN[d.repeat].replace(':n', d.interval) : strings.frequencies[d.repeat];
        if (d.repeat_until) {
            const date = new Intl.DateTimeFormat(locale, { dateStyle: 'medium' }).format(parseLocal(d.repeat_until));
            text += ' ' + strings.untilDate.replace(':date', date);
        }
        return text;
    },

    resultDate(result) {
        const options = result.allDay ? { dateStyle: 'medium' } : { dateStyle: 'medium', timeStyle: 'short' };
        return new Intl.DateTimeFormat(locale, options).format(parseLocal(result.start));
    },

    descriptionHtml() {
        const escaped = (this.detail?.description ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
        return escaped.replace(/(https?:\/\/[^\s<]+)/g, '<a href="$1" target="_blank" rel="noopener noreferrer" class="text-brand-600 underline break-all">$1</a>');
    },

    changeView(view, date) {
        this.viewMenu = false;
        localStorage.setItem('fk:view', view);
        this.calendar.changeView(view, date);
    },

    onTouchStart(event) {
        if (event.touches.length !== 1) return;
        this.touchStart = { x: event.touches[0].clientX, y: event.touches[0].clientY, time: Date.now() };
    },

    onTouchEnd(event) {
        if (!this.touchStart) return;
        const dx = event.changedTouches[0].clientX - this.touchStart.x;
        const dy = event.changedTouches[0].clientY - this.touchStart.y;
        const fast = Date.now() - this.touchStart.time < 600;
        this.touchStart = null;
        if (fast && Math.abs(dx) > 70 && Math.abs(dx) > Math.abs(dy) * 1.8) {
            dx < 0 ? this.calendar.next() : this.calendar.prev();
        }
    },
});

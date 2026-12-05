export function pad(value) {
    return String(value).padStart(2, '0');
}

export function toDateString(date) {
    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function toTimeString(date) {
    return `${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

export function parseLocal(value) {
    if (!value) return null;
    if (value instanceof Date) return new Date(value);
    const [datePart, timePart = '00:00:00'] = value.split('T');
    const [y, m, d] = datePart.split('-').map(Number);
    const [hh, mm] = timePart.split(':').map(Number);
    return new Date(y, m - 1, d, hh || 0, mm || 0);
}

export function addDays(date, days) {
    const copy = new Date(date);
    copy.setDate(copy.getDate() + days);
    return copy;
}

export function addMinutes(date, minutes) {
    return new Date(date.getTime() + minutes * 60000);
}

export function nextFullHour(base = new Date()) {
    const date = new Date(base);
    date.setMinutes(0, 0, 0);
    date.setHours(date.getHours() + 1);
    return date;
}

export function formatRange(start, end, allDay, locale) {
    const dateFmt = new Intl.DateTimeFormat(locale, { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
    const shortDate = new Intl.DateTimeFormat(locale, { weekday: 'short', day: 'numeric', month: 'short' });
    const timeFmt = new Intl.DateTimeFormat(locale, { hour: '2-digit', minute: '2-digit' });

    if (allDay) {
        const lastDay = addDays(end, -1);
        if (toDateString(lastDay) <= toDateString(start)) return dateFmt.format(start);
        return `${shortDate.format(start)} – ${shortDate.format(lastDay)}`;
    }

    if (toDateString(start) === toDateString(end)) {
        return `${dateFmt.format(start)} · ${timeFmt.format(start)} – ${timeFmt.format(end)}`;
    }

    return `${shortDate.format(start)}, ${timeFmt.format(start)} – ${shortDate.format(end)}, ${timeFmt.format(end)}`;
}

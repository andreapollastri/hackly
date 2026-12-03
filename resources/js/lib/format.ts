const relative = new Intl.RelativeTimeFormat(undefined, { numeric: 'auto', style: 'long' });
const dateTime = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' });
const dateOnly = new Intl.DateTimeFormat(undefined, { dateStyle: 'medium' });
const number = new Intl.NumberFormat();

const UNITS: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 60 * 60 * 24 * 365],
    ['month', 60 * 60 * 24 * 30],
    ['week', 60 * 60 * 24 * 7],
    ['day', 60 * 60 * 24],
    ['hour', 60 * 60],
    ['minute', 60],
];

export function timeAgo(value: string | null | undefined, now: number = Date.now()): string {
    if (!value) {
        return '—';
    }

    const seconds = Math.round((new Date(value).getTime() - now) / 1000);

    if (Math.abs(seconds) < 45) {
        return 'just now';
    }

    for (const [unit, size] of UNITS) {
        if (Math.abs(seconds) >= size || unit === 'minute') {
            return relative.format(Math.round(seconds / size), unit);
        }
    }

    return relative.format(seconds, 'second');
}

export function formatDateTime(value: string | null | undefined): string {
    return value ? dateTime.format(new Date(value)) : '—';
}

export function formatDate(value: string | null | undefined): string {
    return value ? dateOnly.format(new Date(value)) : '—';
}

export function formatNumber(value: number): string {
    return number.format(value);
}

export function plural(count: number, singular: string, pluralForm?: string): string {
    return `${formatNumber(count)} ${count === 1 ? singular : (pluralForm ?? `${singular}s`)}`;
}

export function shortId(id: string | null | undefined): string {
    return id ? id.slice(0, 8) : '—';
}

export function durationBetween(start: string | null, end: string | null, now: number = Date.now()): string | null {
    if (!start) {
        return null;
    }

    const seconds = Math.max(0, Math.round(((end ? new Date(end).getTime() : now) - new Date(start).getTime()) / 1000));

    if (seconds < 60) {
        return `${seconds}s`;
    }

    const minutes = Math.floor(seconds / 60);

    if (minutes < 60) {
        return `${minutes}m ${seconds % 60}s`;
    }

    return `${Math.floor(minutes / 60)}h ${minutes % 60}m`;
}

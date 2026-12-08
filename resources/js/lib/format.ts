const money = new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
});

export function formatMoney(cents: number): string {
    return money.format(cents / 100);
}

/**
 * Calendar dates travel as YYYY-MM-DD strings. They are handled as UTC midnight so that the
 * viewer's own timezone can never shift a date onto the previous or next day.
 */
function parseDay(day: string): Date {
    const [year, month, date] = day.split('-').map(Number);

    return new Date(Date.UTC(year, month - 1, date));
}

export function addDays(day: string, days: number): string {
    const date = parseDay(day);
    date.setUTCDate(date.getUTCDate() + days);

    return date.toISOString().slice(0, 10);
}

export function formatDay(
    day: string,
    style: 'long' | 'short' = 'long',
): string {
    return parseDay(day).toLocaleDateString('en-US', {
        timeZone: 'UTC',
        weekday: style,
        month: style,
        day: 'numeric',
        ...(style === 'long' ? { year: 'numeric' } : {}),
    });
}

export function pluralize(count: number, singular: string, plural?: string) {
    return `${count} ${count === 1 ? singular : (plural ?? `${singular}s`)}`;
}

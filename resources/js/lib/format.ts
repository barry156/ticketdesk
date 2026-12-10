const dateTime = new Intl.DateTimeFormat('de-DE', {
    dateStyle: 'medium',
    timeStyle: 'short',
});
const relative = new Intl.RelativeTimeFormat('de-DE', { numeric: 'auto' });

export function formatDateTime(iso: string | null | undefined): string {
    return iso ? dateTime.format(new Date(iso)) : '–';
}

/** "vor 3 Stunden", "in 2 Tagen" */
export function formatRelative(iso: string, now = Date.now()): string {
    const diffMinutes = Math.round((new Date(iso).getTime() - now) / 60_000);
    const abs = Math.abs(diffMinutes);

    if (abs < 60) {
        return relative.format(diffMinutes, 'minute');
    }
    if (abs < 60 * 24) {
        return relative.format(Math.round(diffMinutes / 60), 'hour');
    }

    return relative.format(Math.round(diffMinutes / (60 * 24)), 'day');
}

export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }
    if (bytes < 1024 * 1024) {
        return `${(bytes / 1024).toFixed(0)} KB`;
    }

    return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

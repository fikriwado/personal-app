const timeFormatter = new Intl.DateTimeFormat('id-ID', {
    hour: '2-digit',
    minute: '2-digit',
    hour12: false,
});
const dayFormatter = new Intl.DateTimeFormat('id-ID', {
    day: '2-digit',
    month: 'short',
});

function toDate(value: string | null): Date | null {
    if (!value) {
        return null;
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? null : date;
}

function isSameDay(a: Date, b: Date): boolean {
    return (
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate()
    );
}

export function useWhatsAppFormat() {
    function messageTime(value: string | null): string {
        const date = toDate(value);

        return date ? timeFormatter.format(date) : '';
    }

    function chatTime(value: string | null): string {
        const date = toDate(value);

        if (!date) {
            return '';
        }

        const now = new Date();

        if (isSameDay(date, now)) {
            return timeFormatter.format(date);
        }

        const yesterday = new Date(now);
        yesterday.setDate(now.getDate() - 1);

        if (isSameDay(date, yesterday)) {
            return 'Kemarin';
        }

        return dayFormatter.format(date);
    }

    function initials(name: string): string {
        const letters = name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((word) => word[0]?.toUpperCase() ?? '')
            .join('');

        return letters || 'WA';
    }

    function phone(number: string | null): string {
        return number ? `+${number}` : 'Belum ditautkan';
    }

    function fileSize(bytes: number | null): string {
        if (bytes === null || bytes <= 0) {
            return '';
        }

        const units = ['B', 'KB', 'MB', 'GB'];
        let value = bytes;
        let unit = 0;

        while (value >= 1024 && unit < units.length - 1) {
            value /= 1024;
            unit += 1;
        }

        return `${value.toFixed(unit === 0 ? 0 : 1)} ${units[unit]}`;
    }

    function chatSubtitle(jid: string, isGroup: boolean): string {
        if (isGroup) {
            return 'Grup WhatsApp';
        }

        return `+${jid.split('@')[0]}`;
    }

    return { messageTime, chatTime, initials, phone, chatSubtitle, fileSize };
}

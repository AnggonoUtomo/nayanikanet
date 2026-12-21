const missing = '—';
const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const calendarFormat = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'UTC' });
const monthFormat = new Intl.DateTimeFormat('id-ID', { month: 'long', year: 'numeric', timeZone: 'UTC' });
const clocks = new Map<string, Intl.DateTimeFormat>();
const zoneLabels: Record<string, string> = { 'Asia/Jakarta': 'WIB', 'Asia/Pontianak': 'WIB', 'Asia/Makassar': 'WITA', 'Asia/Jayapura': 'WIT', UTC: 'UTC' };

function calendar(value: string): Date | null {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return null;
    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year, month - 1, day));
    return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day ? date : null;
}

function instant(value: string): Date | null {
    if (!calendar(value.slice(0, 10))) return null;
    let normalized = value.trim().replace(' ', 'T').replace(/(\.\d{3})\d+/, '$1').replace(/([+-]\d{2})$/, '$1:00');
    // Stempel waktu aplikasi tanpa offset berasal dari UTC, bukan zona komputer.
    if (/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}(?::\d{2}(?:\.\d+)?)?$/.test(normalized)) normalized += 'Z';
    if (!/^\d{4}-\d{2}-\d{2}T.+(?:Z|[+-]\d{2}:\d{2})$/.test(normalized)) return null;
    const date = new Date(normalized);
    return Number.isFinite(date.getTime()) ? date : null;
}

function clock(timeZone: string): Intl.DateTimeFormat {
    let formatter = clocks.get(timeZone);
    if (!formatter) {
        formatter = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23', timeZone });
        clocks.set(timeZone, formatter);
    }
    return formatter;
}

export function formatRupiah(value: number | null | undefined): string {
    return typeof value === 'number' && Number.isSafeInteger(value) ? currency.format(value).replace(/\s/g, '') : missing;
}

export function formatDate(value: string | null | undefined, timeZone = 'Asia/Jakarta'): string {
    if (!value) return missing;
    const day = calendar(value);
    if (day) return calendarFormat.format(day);
    const date = instant(value);
    if (!date) return missing;
    try {
        const parts = Object.fromEntries(clock(timeZone).formatToParts(date).map(part => [part.type, part.value]));
        return `${parts.day} ${parts.month} ${parts.year}`;
    } catch { return missing; }
}

export function formatMonth(value: string | null | undefined): string {
    if (!value) return missing;
    const date = calendar(/^\d{4}-\d{2}$/.test(value) ? `${value}-01` : value);
    return date ? monthFormat.format(date) : missing;
}

export function formatDateTime(value: string | null | undefined, timeZone = 'Asia/Jakarta'): string {
    if (!value) return missing;
    const date = instant(value);
    if (!date) return missing;
    try {
        const parts = Object.fromEntries(clock(timeZone).formatToParts(date).map(part => [part.type, part.value]));
        const label = zoneLabels[timeZone] ?? new Intl.DateTimeFormat('id-ID', { timeZone, timeZoneName: 'short' }).formatToParts(date).find(part => part.type === 'timeZoneName')?.value ?? timeZone;
        return `${parts.day} ${parts.month} ${parts.year}, ${parts.hour}.${parts.minute}.${parts.second} ${label}`;
    } catch { return missing; }
}

export function rupiahDigits(value: string): string {
    return /^\d+$/.test(value) ? value.replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
}

export function parseRupiahInput(value: string): string | null {
    const digits = value.trim().replace(/^Rp\s*/i, '').replace(/[.\s]/g, '');
    return /^\d*$/.test(digits) ? digits.replace(/^0+(?=\d)/, '') : null;
}

const MONTHS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

/** "2025-06" -> "Jun 2025" */
export function formatYearMonth(value: string): string {
    const [year, month] = value.split('-');

    return `${MONTHS[Number(month) - 1] ?? ''} ${year}`.trim();
}

const euro = new Intl.NumberFormat('es-ES', { style: 'currency', currency: 'EUR' });
const number = new Intl.NumberFormat('es-ES', { maximumFractionDigits: 1 });
const shortDate = new Intl.DateTimeFormat('es-ES', { day: 'numeric', month: 'short', year: 'numeric' });

export const money = (value: number | null | undefined) => euro.format(Number(value ?? 0));
export const num = (value: number) => number.format(value);

/** "2026-12-06" -> "6 dic 2026" (sin desfase de zona horaria) */
export function formatDate(value: string | null | undefined): string {
    if (!value) return '—';
    const [y, m, d] = value.slice(0, 10).split('-').map(Number);

    return shortDate.format(new Date(y, m - 1, d));
}

/** 135 -> "2 h 15 min" */
export function formatMinutes(minutes: number): string {
    const h = Math.floor(minutes / 60);
    const m = Math.round(minutes % 60);

    return h ? `${h} h${m ? ` ${m} min` : ''}` : `${m} min`;
}

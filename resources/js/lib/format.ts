const MONTHS = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

/** "2025-06" -> "Jun 2025" */
export function formatYearMonth(value: string): string {
    const [year, month] = value.split('-');

    return `${MONTHS[Number(month) - 1] ?? ''} ${year}`.trim();
}

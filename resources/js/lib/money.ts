export function formatPeso(amount: string): string {
    const value = Number(amount);

    if (!Number.isFinite(value)) {
        return amount;
    }

    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value);
}

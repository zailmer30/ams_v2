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

export function formatPesoTrim(amount: string | number): string {
    const value = typeof amount === 'number' ? amount : Number(amount);

    if (!Number.isFinite(value)) {
        return typeof amount === 'string' ? amount : '';
    }

    const whole = Math.abs(value - Math.round(value)) < 0.001;

    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP',
        minimumFractionDigits: whole ? 0 : 2,
        maximumFractionDigits: whole ? 0 : 2,
    }).format(value);
}

export function formatPesoCompact(amount: string | number): string {
    const value = typeof amount === 'number' ? amount : Number(amount);

    if (!Number.isFinite(value)) {
        return typeof amount === 'string' ? amount : '';
    }

    if (Math.abs(value) >= 1_000_000) {
        const millions = value / 1_000_000;
        const digits = Math.abs(value) >= 10_000_000 ? 1 : 2;
        const text = millions.toFixed(digits).replace(/\.?0+$/, '');

        return `₱${text}M`;
    }

    return formatPesoTrim(value);
}

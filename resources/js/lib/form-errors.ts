export function readError(errors: object, field: string): string | undefined {
    const value = Object.getOwnPropertyDescriptor(errors, field)?.value;

    if (typeof value === 'string' && value !== '') {
        return value;
    }

    if (Array.isArray(value)) {
        const first = value.find(
            (item) => typeof item === 'string' && item !== '',
        );

        return typeof first === 'string' ? first : undefined;
    }

    return undefined;
}

export function errorsFor(errors: object, field: string): string[] {
    const messages: string[] = [];
    const direct = readError(errors, field);

    if (direct) {
        messages.push(direct);
    }

    for (const key of Object.keys(errors)) {
        if (!key.startsWith(`${field}.`)) {
            continue;
        }

        const message = readError(errors, key);

        if (message && !messages.includes(message)) {
            messages.push(message);
        }
    }

    return messages;
}

export function sharedErrors(value: unknown): Record<string, string> {
    if (!value || typeof value !== 'object') {
        return {};
    }

    const result: Record<string, string> = {};

    for (const key of Object.keys(value)) {
        const message = readError(value, key);

        if (message) {
            result[key] = message;
        }
    }

    return result;
}

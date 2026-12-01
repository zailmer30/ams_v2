import { usePage } from '@inertiajs/react';

export function can(
    permissions: readonly string[],
    permission: string,
): boolean {
    return permissions.includes(permission);
}

export function useCan(): (permission: string) => boolean {
    const { auth } = usePage().props;

    return (permission: string) => can(auth.permissions, permission);
}

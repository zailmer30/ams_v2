import { useEffect, type RefObject } from 'react';

function isTypingTarget(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    const tag = target.tagName;

    return (
        tag === 'INPUT' ||
        tag === 'TEXTAREA' ||
        tag === 'SELECT' ||
        target.isContentEditable
    );
}

export function useSlashFocus(ref: RefObject<HTMLInputElement | null>): void {
    useEffect(() => {
        const onKey = (event: KeyboardEvent) => {
            if (
                event.key !== '/' ||
                event.metaKey ||
                event.ctrlKey ||
                event.altKey
            ) {
                return;
            }

            if (isTypingTarget(event.target)) {
                return;
            }

            event.preventDefault();
            ref.current?.focus();
        };

        window.addEventListener('keydown', onKey);

        return () => window.removeEventListener('keydown', onKey);
    }, [ref]);
}

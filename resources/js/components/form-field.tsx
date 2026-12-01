import { CircleAlert } from 'lucide-react';
import {
    cloneElement,
    isValidElement,
    useId,
    type ReactElement,
    type ReactNode,
} from 'react';
import { cn } from '@/lib/utils';

type ControlProps = {
    id?: string;
    name?: string;
    required?: boolean;
    'aria-invalid'?: boolean | 'true' | 'false';
    'aria-describedby'?: string;
    'aria-required'?: boolean | 'true' | 'false';
};

export function FormField({
    name,
    label,
    required = false,
    optionalLabel,
    hint,
    error,
    children,
    className,
}: {
    name: string;
    label: string;
    required?: boolean;
    optionalLabel?: string | null;
    hint?: string;
    error?: string;
    children: ReactNode;
    className?: string;
}) {
    const reactId = useId();
    const errorId = `${name}-error-${reactId}`;
    const hintId = `${name}-hint-${reactId}`;
    const describedBy =
        [error ? errorId : null, hint ? hintId : null]
            .filter(Boolean)
            .join(' ') || undefined;
    const optional =
        required || optionalLabel === null
            ? null
            : (optionalLabel ?? 'Optional');

    const control = isValidElement<ControlProps>(children)
        ? cloneElement(children as ReactElement<ControlProps>, {
              id: children.props.id ?? name,
              name: children.props.name ?? name,
              required: required || children.props.required,
              'aria-invalid': error ? true : children.props['aria-invalid'],
              'aria-describedby':
                  [describedBy, children.props['aria-describedby']]
                      .filter(Boolean)
                      .join(' ') || undefined,
              'aria-required': required ? true : undefined,
          })
        : children;

    return (
        <div className={cn('form-field grid gap-1.5', className)}>
            <div className="flex items-baseline justify-between gap-3">
                <label
                    htmlFor={
                        isValidElement<ControlProps>(children)
                            ? (children.props.id ?? name)
                            : name
                    }
                    className="text-[13px] font-medium text-zinc-800"
                >
                    {label}
                    {required && (
                        <span className="text-red-600" aria-hidden>
                            {' '}
                            *
                        </span>
                    )}
                </label>
                {optional && (
                    <span className="text-[11px] text-zinc-500">
                        {optional}
                    </span>
                )}
            </div>
            {control}
            {hint && (
                <p id={hintId} className="text-xs text-zinc-500">
                    {hint}
                </p>
            )}
            {error && (
                <p
                    id={errorId}
                    role="alert"
                    className="flex items-start gap-1 text-xs font-medium text-red-600"
                >
                    <CircleAlert
                        className="mt-0.5 size-3.5 shrink-0"
                        aria-hidden
                    />
                    {error}
                </p>
            )}
        </div>
    );
}

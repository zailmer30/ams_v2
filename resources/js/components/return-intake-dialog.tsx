import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { readError } from '@/lib/form-errors';
import { formatPeso } from '@/lib/money';
import { returnMethod } from '@/routes/intakes';

const REASONS = [
    'Missing valid ID',
    'Incomplete documents',
    "Amount doesn't match bill",
    'Wrong fund source',
] as const;

const REMARK_LIMIT = 500;

export type ReturnIntakeTarget = {
    id: string;
    client_name: string;
    control_number: string | null;
    amount: string | null;
    type: string | null;
};

export function ReturnIntakeDialog({
    intake,
    open,
    onOpenChange,
}: {
    intake: ReturnIntakeTarget | null;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const [remark, setRemark] = useState('');
    const [error, setError] = useState<string | null>(null);
    const [acting, setActing] = useState(false);

    useEffect(() => {
        if (!open) {
            return;
        }

        setRemark('');
        setError(null);
    }, [open, intake?.id]);

    function submit(): void {
        if (intake === null) {
            return;
        }

        const trimmed = remark.trim();

        if (trimmed === '') {
            setError('Add a remark so the encoder knows what to fix.');

            return;
        }

        if (trimmed.length > REMARK_LIMIT) {
            setError('Keep the remark to 500 characters.');

            return;
        }

        router.post(
            returnMethod.url(intake.id),
            { remark: trimmed },
            {
                preserveScroll: true,
                onStart: () => setActing(true),
                onFinish: () => setActing(false),
                onSuccess: () => onOpenChange(false),
                onError: (errors) => {
                    setError(
                        readError(errors, 'remark') ??
                            readError(errors, 'intake') ??
                            'This intake could not be returned.',
                    );
                },
            },
        );
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle>Return intake</DialogTitle>
                    <DialogDescription>
                        It goes back to the encoder. The remark is required and
                        is stored on the status history.
                    </DialogDescription>
                </DialogHeader>
                {intake && (
                    <p className="text-[13px] text-zinc-700">
                        <span className="font-medium text-zinc-900">
                            {intake.client_name}
                        </span>
                        <span className="text-zinc-500">
                            {' '}
                            · {intake.control_number ?? 'No control number'}
                            {intake.type ? ` · ${intake.type}` : ''}
                            {intake.amount
                                ? ` · ${formatPeso(intake.amount)}`
                                : ''}
                        </span>
                    </p>
                )}
                <div>
                    <p className="text-[12px] font-medium text-zinc-500">
                        Common reasons
                    </p>
                    <div className="mt-2 flex flex-wrap gap-1.5">
                        {REASONS.map((reason) => (
                            <button
                                key={reason}
                                type="button"
                                className="rounded-full border border-zinc-200 bg-white px-2.5 py-1 text-[12px] text-zinc-700 hover:bg-zinc-50"
                                onClick={() => {
                                    setRemark(reason);
                                    setError(null);
                                }}
                            >
                                {reason}
                            </button>
                        ))}
                    </div>
                </div>
                <div>
                    <label
                        htmlFor="return-remark"
                        className="text-[13px] font-medium text-zinc-800"
                    >
                        Remark
                        <span className="text-red-600"> *</span>
                    </label>
                    <textarea
                        id="return-remark"
                        className="field mt-1.5 min-h-24 w-full px-3 py-2 text-[13px]"
                        maxLength={REMARK_LIMIT}
                        value={remark}
                        aria-invalid={error ? true : undefined}
                        aria-describedby={
                            error ? 'return-remark-error' : undefined
                        }
                        placeholder="Tell the encoder what to fix."
                        onChange={(event) => {
                            setRemark(event.target.value);
                            setError(null);
                        }}
                    />
                    <div className="mt-1 flex items-start justify-between gap-3">
                        {error ? (
                            <p
                                id="return-remark-error"
                                role="alert"
                                className="text-[12px] font-medium text-red-600"
                            >
                                {error}
                            </p>
                        ) : (
                            <p className="text-[12px] text-zinc-500">
                                Saved with the person who returned it.
                            </p>
                        )}
                        <p className="shrink-0 text-[12px] text-zinc-400 tabular-nums">
                            {remark.length}/{REMARK_LIMIT}
                        </p>
                    </div>
                </div>
                <DialogFooter>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => onOpenChange(false)}
                    >
                        Cancel
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        className="text-red-700"
                        disabled={acting}
                        onClick={submit}
                    >
                        Return intake
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}

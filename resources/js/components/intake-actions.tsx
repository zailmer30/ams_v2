import { Link, router } from '@inertiajs/react';
import { toast } from 'sonner';
import {
    ReportMenu,
    type ReportDocumentOption,
} from '@/components/report-menu';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { readError } from '@/lib/form-errors';
import {
    approve,
    destroy,
    edit,
    release,
    show,
    submit,
} from '@/routes/intakes';

export type IntakeActionTarget = {
    id: string;
    status: string;
    remark?: string | null;
    documents?: ReportDocumentOption[];
};

function reportFailure(errors: object): void {
    toast.error(
        readError(errors, 'intake') ??
            readError(errors, 'remark') ??
            readError(errors, 'ids') ??
            'This intake could not be updated.',
    );
}

export function IntakeActions({
    intake,
    onReturn,
    toIndexOnDelete = false,
    showView = true,
}: {
    intake: IntakeActionTarget;
    onReturn: () => void;
    toIndexOnDelete?: boolean;
    showView?: boolean;
}) {
    const can = useCan();
    const status = intake.status;
    const editable =
        (status === 'Draft' || status === 'Returned') && can('intakes.edit');
    const canSubmit =
        (status === 'Draft' || status === 'Returned') && can('intakes.submit');
    const canApprove = status === 'For review' && can('intakes.approve');
    const canReturn =
        (status === 'For review' || status === 'Approved') &&
        can('intakes.return');
    const canRelease = status === 'Approved' && can('intakes.release');
    const canDelete = status === 'Draft' && can('intakes.delete');
    const viewOnly = status === 'Released';

    function post(url: string): void {
        router.post(
            url,
            {},
            {
                preserveScroll: true,
                onError: reportFailure,
            },
        );
    }

    return (
        <div className="flex flex-wrap items-center justify-end gap-1.5">
            {editable && (
                <Button variant="outline" size="sm" asChild>
                    <Link href={edit.url(intake.id)}>Edit</Link>
                </Button>
            )}
            {canSubmit && (
                <Button
                    type="button"
                    size="sm"
                    onClick={() => post(submit.url(intake.id))}
                >
                    Submit
                </Button>
            )}
            {canApprove && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="text-emerald-700"
                    onClick={() => post(approve.url(intake.id))}
                >
                    Approve
                </Button>
            )}
            {canReturn && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="text-red-700"
                    onClick={onReturn}
                >
                    Return
                </Button>
            )}
            {canRelease && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="text-emerald-700"
                    onClick={() => post(release.url(intake.id))}
                >
                    Release
                </Button>
            )}
            {canDelete && (
                <Button
                    type="button"
                    variant="outline"
                    size="sm"
                    className="text-red-700"
                    onClick={() =>
                        router.delete(destroy.url(intake.id), {
                            data: toIndexOnDelete ? { to_index: true } : {},
                            preserveScroll: true,
                            onError: reportFailure,
                        })
                    }
                >
                    Delete
                </Button>
            )}
            {viewOnly && showView && (
                <Button variant="ghost" size="sm" asChild>
                    <Link href={show.url(intake.id)}>View</Link>
                </Button>
            )}
            <ReportMenu
                intakeId={intake.id}
                documents={intake.documents ?? []}
            />
            {status === 'Returned' && intake.remark && (
                <p
                    className="w-full truncate text-left text-[11px] text-red-700"
                    title={intake.remark}
                >
                    {intake.remark}
                </p>
            )}
        </div>
    );
}

import { Form, Head, Link } from '@inertiajs/react';
import { ShieldOff } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { dashboard, logout } from '@/routes';

const fallback =
    "You don't have permission to view this page. If you think that's a mistake, ask an administrator to review your roles.";

export default function Forbidden({
    permission,
    message,
}: {
    permission?: string | null;
    message?: string | null;
}) {
    const can = useCan();
    const description =
        message &&
        message !== 'This action is unauthorized.' &&
        message !== "You don't have permission to view this page."
            ? message
            : fallback;

    return (
        <>
            <Head title="No access" />
            <div className="flex min-h-[60vh] items-center justify-center px-4 py-16">
                <div className="card w-full max-w-md">
                    <EmptyState
                        icon={ShieldOff}
                        title="No access"
                        description={description}
                        detail={
                            permission ? (
                                <p className="mt-3 font-mono text-xs text-zinc-500">
                                    <span className="sr-only">
                                        Missing permission{' '}
                                    </span>
                                    {permission}
                                </p>
                            ) : undefined
                        }
                        actions={
                            can('dashboard.view') ? (
                                <Button asChild>
                                    <Link href={dashboard()}>
                                        Go to dashboard
                                    </Link>
                                </Button>
                            ) : (
                                <Form {...logout.form()}>
                                    <Button type="submit" variant="outline">
                                        Sign out
                                    </Button>
                                </Form>
                            )
                        }
                    />
                </div>
            </div>
        </>
    );
}

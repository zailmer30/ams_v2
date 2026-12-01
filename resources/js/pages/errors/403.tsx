import { Form, Head, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { dashboard, logout } from '@/routes';

export default function Forbidden({
    permission,
    message,
}: {
    permission?: string | null;
    message?: string | null;
}) {
    const can = useCan();
    const description =
        message && message !== 'This action is unauthorized.'
            ? message
            : "You don't have permission to view this page. If you think that's a mistake, ask an administrator to review your roles.";

    return (
        <>
            <Head title="No access" />
            <div className="flex flex-1 items-center justify-center p-8">
                <div className="max-w-md space-y-4 text-center">
                    <h1 className="text-xl font-semibold">No access</h1>
                    <p className="text-sm text-muted-foreground">
                        {description}
                    </p>
                    {permission && (
                        <p className="font-mono text-xs text-muted-foreground">
                            {permission}
                        </p>
                    )}
                    {can('dashboard.view') ? (
                        <Button asChild>
                            <Link href={dashboard()}>Go to dashboard</Link>
                        </Button>
                    ) : (
                        <Form {...logout.form()}>
                            <Button type="submit" variant="outline">
                                Sign out
                            </Button>
                        </Form>
                    )}
                </div>
            </div>
        </>
    );
}

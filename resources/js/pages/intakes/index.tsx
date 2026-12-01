import { Head, Link } from '@inertiajs/react';
import { FileUser } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { useCan } from '@/lib/can';
import { create } from '@/routes/intakes';

export default function IntakesIndex() {
    const can = useCan();

    return (
        <>
            <Head title="General Intakes" />
            <PageHeader
                title="General Intakes"
                subtitle="Record a client and submit the intake for review."
                actions={
                    can('intakes.create') ? (
                        <Button asChild>
                            <Link href={create.url()}>New intake</Link>
                        </Button>
                    ) : null
                }
            />
            <div className="px-4 py-6 lg:px-8">
                <div className="card">
                    <EmptyState
                        icon={FileUser}
                        title="Start with a new intake"
                        description="The wizard saves a draft, then submits it for review. A control number is assigned on submit."
                        actions={
                            can('intakes.create') ? (
                                <Button asChild>
                                    <Link href={create.url()}>New intake</Link>
                                </Button>
                            ) : null
                        }
                    />
                </div>
            </div>
        </>
    );
}

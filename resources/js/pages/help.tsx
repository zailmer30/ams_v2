import { Head } from '@inertiajs/react';
import { LifeBuoy } from 'lucide-react';
import { EmptyState } from '@/components/empty-state';
import { PageHeader } from '@/components/page-header';

export default function Help() {
    return (
        <>
            <Head title="Help center" />
            <PageHeader
                title="Help center"
                subtitle="Guides for encoding, review, and the queue will live here."
            />
            <div className="px-4 py-6 lg:px-8">
                <div className="card">
                    <EmptyState
                        icon={LifeBuoy}
                        title="Help center"
                        description="There is no help library in this release. Your administrator can review roles if a page is missing."
                    />
                </div>
            </div>
        </>
    );
}

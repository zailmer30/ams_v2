import { ChevronDown, FileText, Printer } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { useCan } from '@/lib/can';
import { print, printMany, show } from '@/routes/intakes/reports';

export type ReportDocumentOption = { key: string; label: string };

/**
 * Documents an intake can print right now. Printing needs reports.print,
 * previewing needs reports.view; the server checks both again.
 */
export function ReportMenu({
    intakeId,
    documents,
    label = 'PDF',
}: {
    intakeId: string;
    documents: ReportDocumentOption[];
    label?: string;
}) {
    const can = useCan();
    const canPrint = can('reports.print');
    const canPreview = can('reports.view');

    if (documents.length === 0 || (!canPrint && !canPreview)) {
        return null;
    }

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button type="button" variant="outline" size="sm">
                    {label}
                    <ChevronDown aria-hidden />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-60">
                {canPrint && (
                    <>
                        <DropdownMenuLabel className="text-[12px] font-medium text-zinc-500">
                            Print (8.5 × 13 in)
                        </DropdownMenuLabel>
                        {documents.map((document) => (
                            <DropdownMenuItem key={document.key} asChild>
                                <a
                                    href={print.url([intakeId, document.key])}
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <Printer aria-hidden />
                                    {document.label}
                                </a>
                            </DropdownMenuItem>
                        ))}
                    </>
                )}
                {canPrint && canPreview && <DropdownMenuSeparator />}
                {canPreview && (
                    <>
                        <DropdownMenuLabel className="text-[12px] font-medium text-zinc-500">
                            Preview
                        </DropdownMenuLabel>
                        {documents.map((document) => (
                            <DropdownMenuItem key={document.key} asChild>
                                <a
                                    href={show.url([intakeId, document.key])}
                                    target="_blank"
                                    rel="noopener"
                                >
                                    <FileText aria-hidden />
                                    {document.label}
                                </a>
                            </DropdownMenuItem>
                        ))}
                    </>
                )}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * One PDF with a packet per selected intake. Selected intakes that cannot
 * print yet (drafts, or not approved) are left out by the server.
 */
export function BulkPrintButton({ ids }: { ids: string[] }) {
    const can = useCan();

    if (!can('reports.print')) {
        return null;
    }

    return (
        <Button variant="outline" size="sm" asChild>
            <a
                href={printMany.url({ query: { ids } })}
                target="_blank"
                rel="noopener"
                title="Composite packet for each selected approved or released intake"
            >
                <Printer aria-hidden />
                Generate PDFs
            </a>
        </Button>
    );
}

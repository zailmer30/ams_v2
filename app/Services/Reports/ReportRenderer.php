<?php

namespace App\Services\Reports;

use App\Enums\ReportDocument;
use App\Models\Intake;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Spatie\LaravelPdf\Enums\Unit;
use Spatie\LaravelPdf\Facades\Pdf;
use Spatie\LaravelPdf\PdfBuilder;

class ReportRenderer
{
    public function __construct(
        private ReportData $data,
        private AuditLogger $audit,
    ) {}

    public function preview(Intake $intake, ReportDocument $document): View
    {
        return view('pdf.report', $this->viewData([$intake], $document));
    }

    /**
     * @param  list<Intake>  $intakes
     */
    public function pdf(array $intakes, ReportDocument $document, User $actor, bool $download): PdfBuilder
    {
        foreach ($intakes as $intake) {
            $this->audit->log('report.printed', $intake, null, [
                'document' => $document->value,
                'control_number' => $intake->control_number,
            ], $actor);
        }

        $builder = Pdf::view('pdf.report', $this->viewData($intakes, $document))
            ->paperSize(8.5, 13, Unit::Inch)
            ->margins(0, 0, 0, 0, Unit::Inch)
            ->portrait();
        $filename = $this->filename($intakes, $document);

        return $download ? $builder->download($filename) : $builder->inline($filename);
    }

    /**
     * @param  list<Intake>  $intakes
     * @return array{title: string, sheets: list<array{views: list<string>, data: array<string, mixed>}>}
     */
    private function viewData(array $intakes, ReportDocument $document): array
    {
        $sheets = [];

        foreach ($intakes as $intake) {
            $sheets[] = [
                'views' => $document->views($intake->intake_type),
                'data' => $this->data->for($intake),
            ];
        }

        $title = count($intakes) === 1
            ? $document->label().' '.($intakes[0]->control_number ?? '')
            : $document->label();

        return ['title' => trim($title), 'sheets' => $sheets];
    }

    /**
     * @param  list<Intake>  $intakes
     */
    private function filename(array $intakes, ReportDocument $document): string
    {
        $suffix = count($intakes) === 1 && $intakes[0]->control_number !== null
            ? $intakes[0]->control_number
            : now()->timezone((string) config('intakes.timezone', 'Asia/Manila'))->format('Y-m-d');

        return $document->value.'-'.$suffix.'.pdf';
    }
}

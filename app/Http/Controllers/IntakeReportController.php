<?php

namespace App\Http\Controllers;

use App\Enums\ReportDocument;
use App\Http\Requests\BulkIntakeIdsRequest;
use App\Models\Intake;
use App\Models\User;
use App\Services\Reports\ReportRenderer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Spatie\LaravelPdf\PdfBuilder;

class IntakeReportController extends Controller
{
    public function __construct(private ReportRenderer $renderer) {}

    public function show(Intake $intake, ReportDocument $document): View
    {
        $this->ensureAvailable($intake, $document);

        return $this->renderer->preview($intake, $document);
    }

    public function print(Request $request, Intake $intake, ReportDocument $document): PdfBuilder
    {
        $this->ensureAvailable($intake, $document);

        return $this->renderer->pdf([$intake], $document, $this->actor($request), $request->boolean('download'));
    }

    /**
     * Prints one packet per selected intake. Intakes the document does not
     * apply to (Drafts, or not yet approved) are skipped.
     */
    public function printMany(BulkIntakeIdsRequest $request): PdfBuilder|RedirectResponse
    {
        $document = ReportDocument::tryFrom($request->string('document')->toString()) ?? ReportDocument::Composite;
        $intakes = Intake::query()
            ->whereIn('id', $request->ids())
            ->orderBy('control_number')
            ->get()
            ->filter(fn (Intake $intake): bool => $document->appliesTo($intake))
            ->values();

        $intakes = array_values($intakes->all());

        if ($intakes === []) {
            return redirect()
                ->back(fallback: route('intakes.index'))
                ->with('error', 'None of the selected intakes can print the '.$document->label().'.');
        }

        return $this->renderer->pdf($intakes, $document, $this->actor($request), $request->boolean('download'));
    }

    /**
     * The six old AMS report URLs printed the latest intake for anyone. They
     * now need a login and reports.view, and only lead to the Reports page.
     */
    public function legacy(): RedirectResponse
    {
        return redirect()->route('reports.index');
    }

    private function ensureAvailable(Intake $intake, ReportDocument $document): void
    {
        abort_unless($document->appliesTo($intake), 404);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }
}

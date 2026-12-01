<?php

namespace App\Http\Controllers;

use App\Exceptions\MissingPermissionException;
use App\Http\Requests\BulkIntakeIdsRequest;
use App\Http\Requests\ExportIntakesRequest;
use App\Http\Requests\IndexIntakesRequest;
use App\Http\Requests\IntakeFormRequest;
use App\Http\Requests\ReturnIntakeRequest;
use App\Models\Intake;
use App\Models\User;
use App\Services\Intakes\IntakeAssessmentPreview;
use App\Services\Intakes\IntakeListing;
use App\Services\Intakes\IntakePageData;
use App\Services\Intakes\IntakeStatusService;
use App\Services\Intakes\IntakeWriter;
use App\Support\IntakeCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IntakeController extends Controller
{
    public function __construct(
        private IntakeWriter $writer,
        private IntakeStatusService $statuses,
        private IntakePageData $pages,
        private IntakeAssessmentPreview $preview,
        private IntakeListing $listing,
    ) {}

    public function index(IndexIntakesRequest $request): Response
    {
        $filters = $request->filters();

        $intakes = $this->listing
            ->decorate($request->order($request->constrain(Intake::query())))
            ->paginate($filters['per_page'])
            ->withQueryString()
            ->through(fn (Intake $intake): array => $this->listing->row($intake));

        return Inertia::render('intakes/index', [
            'intakes' => $intakes,
            'tabCounts' => $this->listing->tabCounts($request->constrain(Intake::query(), false)),
            'filters' => $filters,
            'options' => $this->listing->options(),
        ]);
    }

    public function exportCsv(ExportIntakesRequest $request): StreamedResponse
    {
        $filters = $request->filters();
        $ids = $request->selectedIds();
        $query = $request->order($request->constrain(Intake::query()));

        if ($ids !== []) {
            $query->whereIn('intakes.id', $ids);
        }

        return $this->listing->download($query, $this->actor($request), $filters, $ids);
    }

    public function bulkApprove(BulkIntakeIdsRequest $request): RedirectResponse
    {
        $count = $this->statuses->approveMany($this->actor($request), $request->ids());

        return back()->with('success', $count === 1 ? 'Intake approved.' : $count.' intakes approved.');
    }

    public function bulkDestroy(BulkIntakeIdsRequest $request): RedirectResponse
    {
        $count = $this->statuses->deleteMany($this->actor($request), $request->ids());

        return back()->with('success', $count === 1 ? 'Draft deleted.' : $count.' drafts deleted.');
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', Intake::class);

        return Inertia::render('intakes/wizard', $this->pages->wizard($request, null));
    }

    public function store(IntakeFormRequest $request): RedirectResponse
    {
        $actor = $this->actor($request);
        $intake = $this->writer->create($actor, $request->payload());

        if ($request->boolean('submit')) {
            $intake = $this->statuses->submit($intake, $actor);

            return $this->afterSubmit($actor, $intake);
        }

        return $this->toWizard($request, $intake)->with('success', 'Draft saved.');
    }

    public function show(Intake $intake): Response
    {
        $this->authorize('view', $intake);

        return Inertia::render('intakes/show', [
            'intake' => $this->pages->summary($intake),
        ]);
    }

    public function edit(Request $request, Intake $intake): Response
    {
        $this->authorize('update', $intake);

        return Inertia::render('intakes/wizard', $this->pages->wizard($request, $intake));
    }

    public function update(IntakeFormRequest $request, Intake $intake): RedirectResponse
    {
        $this->writer->update($intake, $this->actor($request), $request->payload());

        return $this->toWizard($request, $intake)->with('success', 'Draft saved.');
    }

    public function submit(IntakeFormRequest $request, Intake $intake): RedirectResponse
    {
        $actor = $this->actor($request);

        if ($request->exists('client_last_name')) {
            $this->writer->update($intake, $actor, $request->payload());
            $intake->refresh();
        }

        $intake = $this->statuses->submit($intake, $actor);

        return $this->afterSubmit($actor, $intake);
    }

    public function approve(Request $request, Intake $intake): RedirectResponse
    {
        $this->statuses->approve($intake, $this->actor($request));

        return back()->with('success', 'Intake approved.');
    }

    public function returnIntake(ReturnIntakeRequest $request, Intake $intake): RedirectResponse
    {
        $this->statuses->return($intake, $this->actor($request), $request->string('remark')->toString());

        return back()->with('success', 'Intake returned.');
    }

    public function release(Request $request, Intake $intake): RedirectResponse
    {
        $this->statuses->release($intake, $this->actor($request));

        return back()->with('success', 'Intake released.');
    }

    public function destroy(Request $request, Intake $intake): RedirectResponse
    {
        $this->statuses->delete($intake, $this->actor($request));

        if ($request->boolean('to_index')) {
            return redirect()->route('intakes.index')->with('success', 'Draft deleted.');
        }

        return redirect()
            ->back(fallback: route('intakes.index'))
            ->with('success', 'Draft deleted.');
    }

    public function assessmentPreview(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User || (! $user->can('intakes.create') && ! $user->can('intakes.edit'))) {
            throw new MissingPermissionException('intakes.create');
        }

        return response()->json([
            'assessment' => $this->preview->fromInput($request->all()),
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(403);
        }

        return $user;
    }

    private function toWizard(Request $request, Intake $intake): RedirectResponse
    {
        $step = $request->string('step')->toString();

        if (! in_array($step, IntakeCatalog::STEPS, true)) {
            $step = 'client';
        }

        return redirect()->route('intakes.edit', [
            'intake' => $intake,
            'step' => $step,
        ]);
    }

    private function afterSubmit(User $actor, Intake $intake): RedirectResponse
    {
        $number = $intake->control_number;
        $message = $number === null
            ? 'Intake submitted for review.'
            : 'Intake submitted. Control number '.$number.'.';

        if ($actor->can('view', $intake)) {
            return redirect()->route('intakes.show', $intake)->with('success', $message);
        }

        if ($actor->can('dashboard.view')) {
            return redirect()->route('dashboard')->with('success', $message);
        }

        return redirect()->route('help')->with('success', $message);
    }
}

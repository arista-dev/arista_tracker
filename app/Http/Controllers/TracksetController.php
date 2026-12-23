<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use App\Models\Trackset;
use App\Models\TracksetDetail;
use App\Support\AppContext;
use App\Support\TrackingPresenter;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Configuration > Track Set Management (permission config.trackset): the navbar company's
 * track sets and their steps. Step rules also live in the trigger trackset_details_reject_rules.
 */
class TracksetController extends Controller
{
    public function __construct(private AppContext $context)
    {
    }

    public function index()
    {
        $this->authorizeConfig();

        return view('configuration.tracksets', [
            'trackSets' => Trackset::getManageable($this->context),
            'company' => $this->context->membership()->company,
        ]);
    }

    public function create()
    {
        $this->authorizeConfig();

        return view('configuration.trackset-form', [
            'trackSet' => null,
            'company' => $this->context->membership()->company,
            'owners' => Company::whereIn('id', Trackset::manageableCompanyIds($this->context))
                ->orderByRaw('id = ? DESC', [$this->context->companyId()])->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeConfig();

        $data = $this->validatedTrackSet($request, null);
        $trackSet = Trackset::saveFromForm((int) $data['company_id'], $data, null);

        return redirect()->route('configuration.trackset.show', $trackSet->id)
            ->with('success', "Track set {$trackSet->name} dibuat. Tambahkan step-nya.");
    }

    public function show(int $id)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);

        return view('configuration.trackset-show', [
            'trackSet' => $trackSet,
            'steps' => $trackSet->details,
            'lastSequence' => (int) $trackSet->details->max('sequence'),
            'roles' => Role::getList(),
            'openTotal' => $trackSet->openTrackingsCount(),
            'openPerStep' => $trackSet->openTrackingsPerStep(),
            'presenter' => TrackingPresenter::class,
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);

        Trackset::saveFromForm($trackSet->company_id, $this->validatedTrackSet($request, $trackSet), $trackSet);

        return back()->with('success', 'Track set diperbarui.');
    }

    public function destroy(int $id)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);
        $trackSet->deleteIfUnused();

        return redirect()->route('configuration.trackset')->with('success', "Track set {$trackSet->name} dihapus.");
    }

    /* ---------------- steps ---------------- */

    public function stepCreate(int $id)
    {
        $this->authorizeConfig();

        return $this->stepForm($this->find($id), null);
    }

    public function stepStore(Request $request, int $id)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);

        $data = $this->validatedStep($request, $trackSet, null);
        $step = $this->rethrowDatabaseRule(fn () => $trackSet->addStep($data, $this->context->user()->id));

        return redirect()->route('configuration.trackset.show', $trackSet->id)->with('success', "Step \"{$step->action}\" ditambahkan.");
    }

    public function stepEdit(int $id, int $stepId)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);

        return $this->stepForm($trackSet, $this->findStep($trackSet, $stepId));
    }

    public function stepUpdate(Request $request, int $id, int $stepId)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);
        $step = $this->findStep($trackSet, $stepId);

        $data = $this->validatedStep($request, $trackSet, $step);
        $this->rethrowDatabaseRule(fn () => $trackSet->updateStep($step, $data));

        return redirect()->route('configuration.trackset.show', $trackSet->id)->with('success', "Step \"{$step->action}\" diperbarui.");
    }

    public function stepMove(Request $request, int $id, int $stepId)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);
        $step = $this->findStep($trackSet, $stepId);
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];

        $this->rethrowDatabaseRule(fn () => $trackSet->moveStep($step, $direction), 'step');

        return back()->with('success', 'Urutan step diperbarui.');
    }

    public function stepDestroy(int $id, int $stepId)
    {
        $this->authorizeConfig();
        $trackSet = $this->find($id);
        $step = $this->findStep($trackSet, $stepId);

        $this->rethrowDatabaseRule(fn () => $trackSet->deleteStep($step), 'step');

        return back()->with('success', "Step \"{$step->action}\" dihapus.");
    }

    /* ---------------- helpers ---------------- */

    private function stepForm(Trackset $trackSet, ?TracksetDetail $step)
    {
        // Reject targets: steps before this one (a new step is added at the end, in front of a final step)
        $limit = $step?->sequence ?? PHP_INT_MAX;

        return view('configuration.trackset-step-form', [
            'trackSet' => $trackSet,
            'step' => $step,
            'roles' => Role::getList(),
            'rejectOptions' => $trackSet->details->filter(fn ($s) => $s->sequence < $limit && ! $s->isFinal())->values(),
        ]);
    }

    private function find(int $id): Trackset
    {
        return Trackset::findManageable($this->context, $id);
    }

    private function findStep(Trackset $trackSet, int $stepId): TracksetDetail
    {
        return $trackSet->details->firstWhere('id', $stepId) ?? abort(404);
    }

    private function validatedTrackSet(Request $request, ?Trackset $trackSet): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            // owner: the navbar company or one of its partners (create only)
            'company_id' => $trackSet ? ['prohibited'] : ['required', 'integer', Rule::in(Trackset::manageableCompanyIds($this->context))],
        ]);
        if (Trackset::isNameTaken($trackSet?->company_id ?? (int) $data['company_id'], $data['name'], $trackSet?->id)) {
            throw ValidationException::withMessages(['name' => 'Nama track set sudah dipakai di perusahaan ini.']);
        }

        return $data;
    }

    private function validatedStep(Request $request, Trackset $trackSet, ?TracksetDetail $step): array
    {
        $limit = $step?->sequence ?? PHP_INT_MAX;
        $earlier = $trackSet->details->filter(fn ($s) => $s->sequence < $limit && ! $s->isFinal())->pluck('id')->all();

        return $request->validate([
            'action' => ['required', 'string', 'max:255'],
            'step_type' => ['required', Rule::in(array_keys(TracksetDetail::TYPE_LABELS))],
            'allowed_roles' => ['nullable', 'array'],
            'allowed_roles.*' => ['integer', 'distinct', Rule::in(Role::getList()->pluck('id')->all())],
            'requires_attachment' => ['nullable', 'boolean'],
            'reject_to_detail_id' => ['nullable', 'required_if:step_type,approval', 'integer', Rule::in($earlier)],
        ], [
            'reject_to_detail_id.required_if' => 'Step approval harus punya tujuan reject.',
            'reject_to_detail_id.in' => 'Tujuan reject harus step sebelum step ini.',
        ]);
    }

    /** Messages of the database rules (trigger, SQLSTATE P0001) shown on the form. */
    private function rethrowDatabaseRule(callable $fn, string $field = 'step_type')
    {
        try {
            return $fn();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== 'P0001') {
                throw $e;
            }
            preg_match('/ERROR:\s+(.*?)(?:\n|\(Connection|$)/', $e->getMessage(), $m);
            throw ValidationException::withMessages([$field => trim($m[1] ?? 'Data tidak valid.')]);
        }
    }

    private function authorizeConfig(): void
    {
        abort_unless($this->context->can('config.trackset'), 403);
    }
}

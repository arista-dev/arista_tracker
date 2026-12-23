<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Brand;
use App\Models\Tracking;
use App\Models\TrackingDetail;
use App\Models\Trackset;
use App\Support\AppContext;
use App\Support\TrackingPresenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TrackingController extends Controller
{
    public function __construct(private AppContext $context)
    {
    }

    public function index(Request $request)
    {
        abort_unless($this->context->can('tracking.view'), 403);

        $canCreate = $this->context->can('tracking.create');

        return view('tracking.index', [
            'trackings' => Tracking::getListTracking($this->context, $request->only(['search', 'trackset_id', 'status'])),
            'trackSets' => Trackset::getByCompanyId($this->context->companyId()),       // Add New: own company's
            'filterTrackSets' => Trackset::getVisibleFor($this->context),              // filter: everything visible
            'canCreate' => $canCreate,
            'canDelete' => $this->context->can('tracking.delete'),
            'masterUnits' => $canCreate ? Brand::getUnitTree() : [],
            // A partner's track sets: only the internal companies linked to that partner
            'branchCompanies' => $canCreate ? Company::getBranchTree($this->context->companyId()) : [],
        ]);
    }

    public function show(string $uuid)
    {
        abort_unless($this->context->can('tracking.view'), 403);

        $tracking = Tracking::getDetail($this->context, $uuid);
        $steps = $tracking->trackset->details;
        $nextStep = $tracking->nextStep();   // also handles a reject back to the step it is on
        $canUpdate = $this->context->can('tracking.update');

        return view('tracking.show', [
            'tracking' => $tracking,
            'steps' => $steps,
            'lastSequence' => (int) $steps->max('sequence'),
            'nextStep' => $nextStep,
            'reverseSteps' => $steps->where('sequence', '<', $tracking->currentDetail->sequence)->values(),
            'timeline' => $tracking->details->sortByDesc(fn($d) => [$d->created_at, $d->id])->values(),
            'milestones' => TrackingPresenter::milestones($tracking, $steps),
            'canUpdate' => $canUpdate,
            'canDelete' => $this->context->can('tracking.delete'),
            'canMoveNext' => $nextStep?->allowsRole($this->context->roleId()) ?? false,
            // Approval flow: open rejection (SA must revise) and the submission being reviewed
            'rejection' => $tracking->openRejection(),
            'underReview' => $nextStep?->isApproval() ? $tracking->latestSubmission() : null,
            // Edit modal (track set is fixed there, so no track set list; trees come from the cache)
            'trackSets' => collect(),
            'masterUnits' => $canUpdate ? Brand::getUnitTree() : [],
            'branchCompanies' => $canUpdate ? Company::getBranchTree($tracking->company_id, $tracking->branch?->company_id) : [],
            'unitIds' => $canUpdate ? Brand::idsForNames($tracking->brand, $tracking->unit_type, $tracking->unit_color)
                : ['brand_id' => null, 'unit_type_id' => null, 'color_id' => null],
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($this->context->can('tracking.create'), 403);

        [$trackset, $data] = $this->validatedTracking($request);

        // Track sets whose first step needs a document (e.g. supplier invoice) require it here
        $first = $trackset->firstStep();
        $request->validate([
            'attachment' => [
                Rule::requiredIf($trackset->needsAttachmentOnCreate()),
                'nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048',
            ],
        ], [
            'attachment.required' => 'Step "' . ($first?->action ?? '-') . '" wajib melampirkan dokumen.',
        ]);

        $tracking = Tracking::createTracking($trackset, $this->context->user()->id, $data,
            $trackset->needsAttachmentOnCreate() ? $request->file('attachment') : null);

        return redirect()->route('tracking.show', $tracking->uuid)
            ->with('success', "Tracking {$tracking->trc_number} dibuat.");
    }

    /** Edit a tracking's data (create_tracking() update path). */
    public function update(Request $request, string $uuid)
    {
        abort_unless($this->context->can('tracking.update'), 403);
        $tracking = Tracking::findVisible($this->context, $uuid);

        // The track set is fixed once the tracking exists; update_tracking() never changes it
        [, $data] = $this->validatedTracking($request, $tracking);
        $tracking->updateTracking($this->context->user()->id, $data);

        return redirect()->route('tracking.show', $tracking->uuid)->with('success', 'Tracking diperbarui.');
    }

    public function updateStatus(Request $request, string $uuid)
    {
        abort_unless($this->context->can('tracking.update'), 403);
        $tracking = Tracking::findVisible($this->context, $uuid);

        $data = $request->validate([
            'action' => ['required', Rule::in(TrackingDetail::ACTIONS)],
            'notes' => ['nullable', 'string', 'max:2000'],
            'target_step_id' => ['nullable', 'integer'],
            'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        $tracking->applyAction(
            $data['action'],
            $this->context->user()->id,
            $data['notes'] ?? null,
            $data['target_step_id'] ?? null,
            $request->file('attachment'),
            $this->context->companyId(),
        );

        return redirect()->route('tracking.show', $tracking->uuid)->with('success', 'Status updated.');
    }

    /** Delete: needs the tracking.delete permission (role in the current company), a tracking the user can see, and not completed. */
    public function destroy(string $uuid)
    {
        abort_unless($this->context->can('tracking.delete'), 403);

        $tracking = Tracking::findVisible($this->context, $uuid);
        $tracking->deleteBy($this->context->user()->id);

        return redirect()->route('tracking.index')->with('success', "Tracking {$tracking->trc_number} dihapus.");
    }

    /** Download one attachment, only through a tracking the user can see. */
    public function attachment(string $uuid, int $attachmentId)
    {
        abort_unless($this->context->can('tracking.view'), 403);

        return Tracking::findVisible($this->context, $uuid)->findAttachment($attachmentId)->download();
    }

    /** Image attachment shown inline (thumbnail), same access check as the download. */
    public function attachmentPreview(string $uuid, int $attachmentId)
    {
        abort_unless($this->context->can('tracking.view'), 403);

        return Tracking::findVisible($this->context, $uuid)->findAttachment($attachmentId)->preview();
    }

    /**
     * Validate the create/edit form and turn it into the p_data payload for
     * save_tracking(). Returns [Trackset, array $data].
     */
    private function validatedTracking(Request $request, ?Tracking $existing = null): array
    {
        $data = $request->validate([
            // New: a track set of the selected company. Edit: the tracking's own (it may belong to
            // another company, e.g. a supplier's track set handled at an internal branch)
            'trackset_id' => $existing
                ? ['required', 'integer', Rule::in([$existing->trackset_id])]
                : [
                    'required',
                    'integer',
                    Rule::exists('tracksets', 'id')
                        ->where('company_id', $this->context->companyId())->where('is_active', true)->whereNull('deleted_at')
                ],
            // Internal company + branch doing the work: part of the TRC number
            // ...an internal company linked to the track set's company when that is a partner
            'company_id' => [
                'required',
                'integer',
                Rule::in([
                    ...array_column(Company::getBranchTree($existing?->company_id ?? $this->context->companyId()), 'id'),
                    // an existing tracking keeps its company even if the link was deactivated later
                    ...array_filter([$existing?->branch?->company_id]),
                ]),
            ],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('company_id', (int) $request->input('company_id')),
            ],
            'vin' => ['required', 'string', 'min:10', 'alpha_num'],
            'engine_number' => ['required', 'string', 'max:50'],
            'plate_number' => ['required', 'string', 'max:20'],
            'reference_no' => ['nullable', 'string', 'max:50'],
            'brand_id' => ['required', 'integer', Rule::exists('brand', 'id')->where('deleted', false)],
            'unit_type_id' => [
                'required',
                'integer',
                Rule::exists('unit_type', 'id')
                    ->where('brand_id', (int) $request->input('brand_id'))->where('deleted', false)
            ],
            'color_id' => [
                'nullable',
                'integer',
                Rule::exists('color', 'id')
                    ->where('unit_type_id', (int) $request->input('unit_type_id'))->where('deleted', false)
            ],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:2000'],
            'customer_phone' => ['nullable', 'string', 'max:30'],
            'est_finish_date' => ['nullable', 'date'],
        ], [
            'company_id.in' => 'Perusahaan ini tidak terhubung (partner) dengan perusahaan track set.',
        ]);

        $trackset = Trackset::findOrFail($data['trackset_id']);

        // Trackings keep the names (a snapshot), so renaming master data later doesn't rewrite them
        $names = Brand::resolveNames($data['brand_id'], $data['unit_type_id'], $data['color_id'] ?? null);
        unset($data['trackset_id'], $data['brand_id'], $data['unit_type_id'], $data['color_id']);

        $data = $names + $data;
        $data['vin'] = strtoupper($data['vin']);
        $data['plate_number'] = strtoupper($data['plate_number']);

        return [$trackset, $data];
    }
}

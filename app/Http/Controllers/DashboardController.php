<?php

namespace App\Http\Controllers;

use App\Models\Tracking;
use App\Models\Trackset;
use App\Models\TracksetDetail;
use App\Support\AppContext;
use App\Support\TrackingPresenter;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private AppContext $context)
    {
    }

    public function index(Request $request)
    {
        // No dashboard for this role (e.g. external Customer HO): go to the user's own home page
        if (! $this->context->can('dashboard.view')) {
            $home = $this->context->homeRoute();
            abort_if($home === 'dashboard' || $home === 'login', 403);

            return redirect()->route($home);
        }

        $trackSets = Trackset::getForDashboard($this->context->companyId());

        // Default to the busiest track set, not the first one alphabetically
        $trackset = $trackSets->firstWhere('id', $request->integer('trackset_id'))
            ?? $trackSets->sortByDesc('trackings_count')->first();
        if (! $trackset) {
            return view('dashboard.index', ['trackSets' => $trackSets, 'trackset' => null]);
        }

        $steps = $trackset->details;
        $lastSequence = (int) $steps->max('sequence');
        $counts = Tracking::getStatusCounts($this->context, $trackset->id);

        $cards = $steps->map(fn (TracksetDetail $s) => [
            'id' => $s->id,
            'ord' => $s->sequence,
            'label' => $s->action,
            'color' => TrackingPresenter::stepColor($s, $lastSequence),
            'total' => (int) ($counts[$s->id] ?? 0),
        ])->all();

        $total = (int) $counts->sum();
        $done = Tracking::countFinished($this->context, $trackset->id);
        $open = (int) ($counts[$steps->first()?->id] ?? 0);

        $notFinished = Tracking::getUnfinishedList($this->context, $trackset->id);

        $milestones = [];
        foreach ($notFinished as $t) {
            $milestones[$t->uuid] = TrackingPresenter::milestones($t, $steps);
        }

        return view('dashboard.index', [
            'trackSets' => $trackSets,
            'trackset' => $trackset,
            'cards' => $cards,
            'summary' => ['wip' => max(0, $total - $done - $open), 'done' => $done, 'total' => $total],
            'notFinished' => $notFinished,
            'milestones' => $milestones,
        ]);
    }

    /** Trackings in one status (step), opened from a dashboard card. */
    public function list(Request $request)
    {
        abort_unless($this->context->can('dashboard.view'), 403);

        $step = TracksetDetail::findForCompany($this->context->companyId(), $request->integer('status'));

        return view('dashboard.list', [
            'step' => $step,
            'rows' => Tracking::getListByStep($this->context, $step->id, $request->query('pending') === '1'),
        ]);
    }

    /** Navbar company switcher. */
    public function switchCompany(Request $request)
    {
        $data = $request->validate(['company_id' => ['required', 'integer']]);

        if (! $this->context->switchCompany($data['company_id'])) {
            return back()->with('error', 'You are not registered in that company.');
        }

        // New company: drop leftovers from the old one, keep the login
        $request->session()->regenerateToken();

        return redirect()->route($this->context->homeRoute());
    }
}

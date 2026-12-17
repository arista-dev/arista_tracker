<?php

namespace App\Http\Controllers;

use App\Support\DemoData;
use Illuminate\Http\Request;

/**
 * UI prototype controller: every page renders with static demo data.
 * No database, no authentication, forms do not submit anywhere yet.
 */
class UiController extends Controller
{
    public function login()
    {
        return view('auth.login');
    }

    public function dashboard()
    {
        $notFinished = array_values(array_filter(DemoData::trackings(), fn ($t) => ! $t['isFinish']));

        $milestones = [];
        foreach ($notFinished as $t) {
            $milestones[$t['uuid']] = DemoData::milestones($t);
        }

        return view('dashboard.index', [
            'data' => DemoData::dashboard(),
            'trackSets' => DemoData::trackSets(),
            'notFinished' => $notFinished,
            'milestones' => $milestones,
        ]);
    }

    public function dashboardList(Request $request)
    {
        $statusId = (int) $request->query('status', 3);
        $status = DemoData::status($statusId);

        return view('dashboard.list', [
            'status' => $status,
            'rows' => array_values(array_filter(DemoData::trackings(), fn ($t) => $t['status']['id'] === $statusId)),
        ]);
    }

    public function trackingIndex()
    {
        return view('tracking.index', [
            'trackings' => DemoData::trackings(),
            'trackSets' => DemoData::trackSets(),
            'brands' => DemoData::brands(),
            'unitTypes' => DemoData::unitTypes(),
            'colors' => DemoData::colors(),
        ]);
    }

    public function trackingShow(string $uuid)
    {
        $tracking = DemoData::find(DemoData::trackings(), 'uuid', $uuid) ?? DemoData::trackings()[0];
        $statuses = DemoData::statuses();
        $next = DemoData::find($statuses, 'ord', $tracking['status']['ord'] + 1);

        return view('tracking.show', [
            'tracking' => $tracking,
            'statuses' => $statuses,
            'nextStatus' => $next,
            'timeline' => DemoData::timeline($tracking),
            'team' => DemoData::team(),
            'panels' => DemoData::panels(),
            'pendingOptions' => DemoData::pendingOptions(),
        ]);
    }

    public function report()
    {
        return view('report.index', [
            'trackSets' => DemoData::trackSets(),
            'rows' => DemoData::trackings(),
            'statuses' => DemoData::statuses(),
        ]);
    }

    public function scanQr()
    {
        return view('scan-qr.index');
    }

    public function evccidIndex()
    {
        return view('evccid.index', ['rows' => DemoData::evccids(), 'brands' => DemoData::brands()]);
    }

    public function evccidShow(string $evccid)
    {
        $row = DemoData::find(DemoData::evccids(), 'evccid', $evccid) ?? DemoData::evccids()[0];

        return view('evccid.show', ['row' => $row, 'sessions' => DemoData::chargingSessions()]);
    }

    public function campaignIndex()
    {
        return view('evccid.campaigns', ['campaigns' => DemoData::campaigns()]);
    }

    public function campaignShow(int $id)
    {
        $campaign = DemoData::find(DemoData::campaigns(), 'id', $id) ?? DemoData::campaigns()[0];

        return view('evccid.campaign-show', [
            'campaign' => $campaign,
            'registered' => DemoData::evccids(),
            'summary' => DemoData::campaignSummary(),
        ]);
    }

    public function campaignVehicles()
    {
        return view('evccid.campaign-vehicles', [
            'campaigns' => DemoData::campaigns(),
            'vehicles' => DemoData::evccids(),
        ]);
    }

    public function otp(Request $request)
    {
        return view('evccid.otp', ['phone' => $request->query('phone')]);
    }

    public function users()
    {
        return view('configuration.users', [
            'users' => DemoData::users(),
            'companies' => DemoData::companies(),
            'roles' => DemoData::roles(),
        ]);
    }

    public function roles()
    {
        return view('configuration.roles', ['roles' => DemoData::roles(), 'menus' => DemoData::menus()]);
    }

    public function trackSets()
    {
        return view('configuration.tracksets', ['trackSets' => DemoData::trackSets(), 'companies' => DemoData::companies()]);
    }

    public function trackSetShow(int $id)
    {
        $trackSet = DemoData::find(DemoData::trackSets(), 'id', $id) ?? DemoData::trackSets()[0];

        return view('configuration.trackset-show', ['trackSet' => $trackSet, 'statuses' => DemoData::statuses()]);
    }

    public function viewer()
    {
        return view('viewer.index', ['companies' => DemoData::companies(), 'trackSets' => DemoData::trackSets()]);
    }

    public function viewerShow()
    {
        $tracking = DemoData::tracking(2239);

        return view('viewer.show', [
            'tracking' => $tracking,
            'statuses' => DemoData::statuses(),
            'timeline' => DemoData::timeline($tracking),
            'companies' => DemoData::companies(),
            'trackSets' => DemoData::trackSets(),
        ]);
    }
}

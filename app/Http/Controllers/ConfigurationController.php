<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Role;
use App\Models\Trackset;
use App\Models\User;
use App\Support\AppContext;
use App\Support\TrackingPresenter;

class ConfigurationController extends Controller
{
    /** Permission keys a role can have (role_permission.permission). */
    public const PERMISSIONS = [
        'dashboard.view' => 'Dashboard',
        'tracking.view' => 'Tracking – view',
        'tracking.create' => 'Tracking – create',
        'tracking.update' => 'Tracking – update status',
        'tracking.delete' => 'Tracking – delete',
        'tracking.all_access' => 'Tracking – see all in company',
        'tracking.logistic' => 'Tracking – logistic',
        'report.view' => 'Report – view',
        'report.export' => 'Report – export',
        'config.user' => 'Config – users',
        'config.role' => 'Config – roles',
        'config.trackset' => 'Config – track sets',
    ];

    public function __construct(private AppContext $context)
    {
    }

    /** Users registered in the current company. */
    public function users()
    {
        abort_unless($this->context->can('config.user'), 403);
        $companyId = $this->context->companyId();

        return view('configuration.users', [
            'users' => User::getListByCompany($companyId),
            'companyId' => $companyId,
            'companies' => Company::getList(),
            'roles' => Role::getList(),
        ]);
    }

    public function roles()
    {
        abort_unless($this->context->can('config.role'), 403);

        return view('configuration.roles', [
            'roles' => Role::getList(withPermissions: true),
            'permissions' => self::PERMISSIONS,
        ]);
    }

    public function trackSets()
    {
        abort_unless($this->context->can('config.trackset'), 403);

        return view('configuration.tracksets', [
            'trackSets' => Trackset::getByCompanyId($this->context->companyId(), activeOnly: false, withCounts: true),
            'company' => $this->context->membership()->company,
        ]);
    }

    public function trackSetShow(int $id)
    {
        abort_unless($this->context->can('config.trackset'), 403);

        $trackSet = Trackset::findForCompany($this->context->companyId(), $id);

        return view('configuration.trackset-show', [
            'trackSet' => $trackSet,
            'steps' => $trackSet->details,
            'lastSequence' => (int) $trackSet->details->max('sequence'),
            'roles' => Role::getList(),
            'presenter' => TrackingPresenter::class,
        ]);
    }
}

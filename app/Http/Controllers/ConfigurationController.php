<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\Trackset;
use App\Models\User;
use App\Support\AppContext;
use App\Support\TrackingPresenter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ConfigurationController extends Controller
{
    /** Permission keys a role can have (role_permission.permission). */
    public const PERMISSIONS = [
        'dashboard.view' => 'Dashboard',
        'tracking.view' => 'Tracking – view',
        'tracking.create' => 'Tracking – create',
        'tracking.update' => 'Tracking – update status',
        'tracking.delete' => 'Tracking – delete',
        'tracking.logistic' => 'Tracking – logistic',
        'report.view' => 'Report – view',
        'report.export' => 'Report – export',
        'config.company' => 'Config – companies',
        'config.user' => 'Config – users',
        'config.role' => 'Config – roles',
        'config.trackset' => 'Config – track sets',
    ];

    public function __construct(private AppContext $context)
    {
    }

    /** Master User: users with a membership in any company this admin manages. */
    public function users()
    {
        abort_unless($this->context->can('config.user'), 403);
        $manageable = $this->context->user()->manageableCompanyIds();

        return view('configuration.users', [
            'users' => User::getListByCompanies($manageable),
            'manageable' => $manageable,
            'me' => $this->context->user()->id,
        ]);
    }

    public function userCreate()
    {
        abort_unless($this->context->can('config.user'), 403);

        return $this->userForm(null);
    }

    public function userStore(Request $request)
    {
        abort_unless($this->context->can('config.user'), 403);
        $manageable = $this->context->user()->manageableCompanyIds();

        $user = User::saveFromForm($this->validatedUser($request, null, $manageable), null, $manageable);

        return redirect()->route('configuration.user')->with('success', "User {$user->username} dibuat.");
    }

    public function userEdit(int $id)
    {
        abort_unless($this->context->can('config.user'), 403);

        return $this->userForm($this->findManagedUser($id));
    }

    public function userUpdate(Request $request, int $id)
    {
        abort_unless($this->context->can('config.user'), 403);
        $user = $this->findManagedUser($id);
        $manageable = $this->context->user()->manageableCompanyIds();

        User::saveFromForm($this->validatedUser($request, $user, $manageable), $user, $manageable);

        return redirect()->route('configuration.user')->with('success', "User {$user->username} diperbarui.");
    }

    /** Activate / deactivate (users are never deleted here). */
    public function userToggle(int $id)
    {
        abort_unless($this->context->can('config.user'), 403);
        $user = $this->findManagedUser($id);
        abort_if($user->id === $this->context->user()->id, 422, 'You cannot deactivate yourself.');

        $user->forceFill(['is_active' => ! $user->is_active])->save();

        return back()->with('success', "User {$user->username} " . ($user->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    private function userForm(?User $user)
    {
        $manageable = $this->context->user()->manageableCompanyIds();

        return view('configuration.user-form', [
            'editUser' => $user,
            'companyOptions' => User::membershipOptions($manageable),
            'roles' => Role::getList(),
            'rows' => old('memberships', $user ? $user->membershipRows($manageable) : [
                ['company_id' => $this->context->companyId(), 'branch_id' => null, 'role_id' => null],
            ]),
            'otherMemberships' => $user
                ? $user->details()->whereNotIn('company_id', $manageable)->with(['company', 'role'])->get()
                : collect(),
        ]);
    }

    /** A user this admin may edit: one with a membership in a company they manage; 404 otherwise. */
    private function findManagedUser(int $id): User
    {
        $manageable = $this->context->user()->manageableCompanyIds();

        return User::whereKey($id)
            ->whereHas('details', fn ($q) => $q->whereIn('company_id', $manageable))
            ->firstOrFail();
    }

    private function validatedUser(Request $request, ?User $user, array $manageable): array
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'user_type' => ['required', Rule::in([User::TYPE_INTERNAL, User::TYPE_EXTERNAL])],
            'is_active' => ['nullable', 'boolean'],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'max:255', 'confirmed'],
            'memberships' => ['required', 'array', 'min:1'],
            'memberships.*.company_id' => ['required', 'integer', 'distinct', Rule::in($manageable)],
            'memberships.*.branch_id' => ['nullable', 'integer'],
            'memberships.*.role_id' => ['required', 'integer', Rule::exists('roles', 'id')->where('deleted', false)],
        ], [
            'username.regex' => 'Username hanya huruf, angka, titik, minus dan garis bawah.',
            'memberships.required' => 'Tambahkan minimal satu perusahaan.',
            'memberships.*.company_id.in' => 'Anda tidak bisa mengatur user di perusahaan ini.',
            'memberships.*.company_id.distinct' => 'Perusahaan yang sama dipilih dua kali.',
        ]);

        $errors = [];
        if (User::isTaken('username', $data['username'], $user?->id)) {
            $errors['username'] = 'Username sudah dipakai.';
        }
        if (! empty($data['email']) && User::isTaken('email', $data['email'], $user?->id)) {
            $errors['email'] = 'Email sudah dipakai.';
        }

        $companies = collect(User::membershipOptions($manageable))->keyBy('id');
        foreach ($data['memberships'] as $i => $m) {
            $company = $companies->get((int) $m['company_id']);
            if ($company['type'] !== $data['user_type']) {
                $errors["memberships.$i.company_id"] = $data['user_type'] === User::TYPE_INTERNAL
                    ? 'User internal hanya bisa di perusahaan internal.'
                    : 'User external hanya bisa di perusahaan external.';
                continue;
            }
            if ($data['user_type'] === User::TYPE_INTERNAL) {
                $branchIds = collect($company['branches'])->pluck('id')->all();
                if (empty($m['branch_id']) || ! in_array((int) $m['branch_id'], $branchIds, true)) {
                    $errors["memberships.$i.branch_id"] = 'Pilih branch dari perusahaan ini.';
                }
            }
        }

        // Don't lock yourself out: keep your own membership in the company you are working in
        if ($user && $user->id === $this->context->user()->id) {
            if (! collect($data['memberships'])->contains(fn ($m) => (int) $m['company_id'] === $this->context->companyId())) {
                $errors['memberships'] = 'Anda tidak bisa menghapus keanggotaan Anda sendiri di perusahaan aktif.';
            }
            if (! ($data['is_active'] ?? false)) {
                $errors['is_active'] = 'Anda tidak bisa menonaktifkan diri sendiri.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $data;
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

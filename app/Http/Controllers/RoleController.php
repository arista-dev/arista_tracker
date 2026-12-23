<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\UserDetail;
use App\Support\AppContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Configuration > Role Management (permission config.role). Roles are shared by all companies.
 * Permission labels come from standar_values (purpose role_label).
 */
class RoleController extends Controller
{
    public function __construct(private AppContext $context)
    {
    }

    public function index()
    {
        $this->authorizeConfig();

        return view('configuration.roles', [
            'roles' => Role::getListForConfig(),
            'permissions' => Role::permissionLabels(),
            'myRoleId' => $this->context->roleId(),
        ]);
    }

    public function create()
    {
        $this->authorizeConfig();

        return $this->form(null);
    }

    public function store(Request $request)
    {
        $this->authorizeConfig();

        $role = Role::saveFromForm($this->validated($request, null), null);

        return redirect()->route('configuration.role')->with('success', "Role {$role->name} dibuat.");
    }

    public function edit(int $id)
    {
        $this->authorizeConfig();

        return $this->form(Role::active()->findOrFail($id));
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeConfig();
        $role = Role::active()->findOrFail($id);

        Role::saveFromForm($this->validated($request, $role), $role);

        return redirect()->route('configuration.role')->with('success', "Role {$role->name} diperbarui.");
    }

    /** Delete (deleted flag) only when no user and no step uses the role any more. */
    public function destroy(int $id)
    {
        $this->authorizeConfig();
        $role = Role::active()->findOrFail($id);

        $members = UserDetail::where('role_id', $role->id)->count();
        $steps = $role->stepsUsing()->count();
        if ($role->id === $this->context->roleId() || $members || $steps) {
            return back()->withErrors(['role' => "Role {$role->name} tidak bisa dihapus: masih dipakai oleh {$members} user dan {$steps} step."]);
        }

        $role->markDeleted();

        return redirect()->route('configuration.role')->with('success', "Role {$role->name} dihapus.");
    }

    private function form(?Role $role)
    {
        return view('configuration.role-form', [
            'role' => $role,
            'groups' => Role::permissionGroups(),
            'checked' => old('permissions', $role?->permissions->pluck('permission')->all() ?? []),
            'members' => $role ? UserDetail::where('role_id', $role->id)->with(['user', 'company'])->get() : collect(),
            'steps' => $role ? $role->stepsUsing() : collect(),
            'isMine' => $role && $role->id === $this->context->roleId(),
        ]);
    }

    private function validated(Request $request, ?Role $role): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'tracking_access' => ['required', Rule::in(array_keys(Role::ACCESS_LABELS))],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_keys(Role::permissionLabels()))],
        ]);

        if (Role::isNameTaken($data['name'], $role?->id)) {
            throw ValidationException::withMessages(['name' => 'Nama role sudah dipakai.']);
        }
        // Don't lock yourself out of this screen
        if ($role && $role->id === $this->context->roleId() && ! in_array('config.role', $data['permissions'] ?? [], true)) {
            throw ValidationException::withMessages(['permissions' => 'Ini role Anda sendiri: izin "config.role" tidak bisa dilepas.']);
        }

        return $data;
    }

    private function authorizeConfig(): void
    {
        abort_unless($this->context->can('config.role'), 403);
    }
}

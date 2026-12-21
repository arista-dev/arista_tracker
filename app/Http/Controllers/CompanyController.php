<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\CompanyDetail;
use App\Support\AppContext;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Configuration > Master Company: companies (internal / external) and the partner links
 * between them (company_details). Permission config.company. Companies are shared master data,
 * so anyone with the permission manages all of them.
 */
class CompanyController extends Controller
{
    public function __construct(private AppContext $context)
    {
    }

    public function index()
    {
        $this->authorizeConfig();

        return view('configuration.companies', [
            'companies' => Company::getListForConfig(),
        ]);
    }

    public function create()
    {
        $this->authorizeConfig();

        return view('configuration.company-form', [
            'company' => null,
            'parents' => Company::parentOptions(),
            'internals' => Company::where('company_type', Company::TYPE_INTERNAL)->orderBy('code')->get(),
            'externals' => Company::where('company_type', Company::TYPE_EXTERNAL)->orderBy('code')->get(),
            'codeLocked' => false,
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeConfig();

        $data = $this->validated($request, null);
        $company = $this->rethrowDatabaseRule(fn () => Company::createFromForm($data, $this->context->user()->id));

        return redirect()->route('configuration.company.edit', $company->id)
            ->with('success', "Company {$company->code} dibuat (dengan branch HO).");
    }

    public function edit(int $id)
    {
        $this->authorizeConfig();
        $company = Company::findOrFail($id);

        return view('configuration.company-form', [
            'company' => $company,
            'parents' => Company::parentOptions($company),
            'links' => $company->links(),
            'linkOptions' => $company->linkOptions(),
            'branches' => $company->branches()->orderByDesc('is_ho')->orderBy('branch_name')->get(),
            'codeLocked' => $company->hasTrackings(),
        ]);
    }

    public function update(Request $request, int $id)
    {
        $this->authorizeConfig();
        $company = Company::findOrFail($id);

        $data = $this->validated($request, $company);
        $this->rethrowDatabaseRule(fn () => $company->updateFromForm($data));

        return redirect()->route('configuration.company.edit', $company->id)->with('success', "Company {$company->code} diperbarui.");
    }

    /** Link this company to a company of the other type. */
    public function linkStore(Request $request, int $id)
    {
        $this->authorizeConfig();
        $company = Company::findOrFail($id);

        $data = $request->validate([
            'link_company_id' => ['required', 'integer', Rule::in($company->linkOptions()->pluck('id')->all())],
        ], [
            'link_company_id.required' => 'Pilih perusahaan yang akan dihubungkan.',
            'link_company_id.in' => 'Perusahaan ini tidak bisa dihubungkan (tipe sama atau sudah terhubung).',
        ]);

        $other = Company::findOrFail($data['link_company_id']);
        $this->rethrowDatabaseRule(fn () => CompanyDetail::link($company, $other, $this->context->user()->id), 'link_company_id');

        return back()->with('success', "{$company->code} terhubung dengan {$other->code}.");
    }

    /** Activate / deactivate a link (inactive: no new trackings, existing ones stay). */
    public function linkToggle(int $id, int $linkId)
    {
        $this->authorizeConfig();
        $company = Company::findOrFail($id);
        $link = CompanyDetail::findForCompany($company->id, $linkId);

        $link->update(['is_active' => ! $link->is_active]);
        $other = $link->counterpartOf($company);

        return back()->with('success', "Link {$company->code} – {$other?->code} " . ($link->is_active ? 'diaktifkan.' : 'dinonaktifkan.'));
    }

    /** Remove a link (soft delete). */
    public function linkDestroy(int $id, int $linkId)
    {
        $this->authorizeConfig();
        $company = Company::findOrFail($id);
        $link = CompanyDetail::findForCompany($company->id, $linkId);
        $other = $link->counterpartOf($company);

        $link->delete();

        return back()->with('success', "Link {$company->code} – {$other?->code} dihapus.");
    }

    private function authorizeConfig(): void
    {
        abort_unless($this->context->can('config.company'), 403);
    }

    private function validated(Request $request, ?Company $company): array
    {
        $codeLocked = $company && $company->hasTrackings();
        $type = $company ? $company->company_type : $request->input('company_type');

        $data = $request->validate([
            'code' => $codeLocked ? ['prohibited'] : ['required', 'string', 'max:10', 'regex:/^[A-Za-z0-9]+$/'],
            'name' => ['required', 'string', 'max:255'],
            'company_type' => $company ? ['prohibited'] : ['required', Rule::in([Company::TYPE_INTERNAL, Company::TYPE_EXTERNAL])],
            'parent_id' => ['nullable', 'integer', Rule::in(Company::parentOptions($company)->pluck('id')->all())],
            'link_ids' => $company ? ['prohibited'] : ['nullable', 'array'],
            'link_ids.*' => ['integer', 'distinct', Rule::exists('companies', 'id')
                ->where('company_type', $type === Company::TYPE_INTERNAL ? Company::TYPE_EXTERNAL : Company::TYPE_INTERNAL)
                ->whereNull('deleted_at')],
        ], [
            'code.regex' => 'Kode hanya huruf dan angka (dipakai di nomor TRC).',
            'code.prohibited' => 'Kode tidak bisa diubah karena sudah dipakai di nomor TRC.',
            'parent_id.in' => 'Parent harus perusahaan internal, bukan perusahaan ini sendiri atau anaknya.',
        ]);

        if (! $codeLocked && Company::isCodeTaken($data['code'], $company?->id)) {
            throw ValidationException::withMessages(['code' => 'Kode sudah dipakai.']);
        }
        if ($type === Company::TYPE_EXTERNAL && ! empty($data['parent_id'])) {
            throw ValidationException::withMessages(['parent_id' => 'Perusahaan external tidak punya parent; hubungkan sebagai partner.']);
        }

        return $data;
    }

    /** The database triggers enforce the same rules: show their message on the form field (HINT). */
    private function rethrowDatabaseRule(callable $fn, string $fallbackField = 'name')
    {
        try {
            return $fn();
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== 'P0001') {
                throw $e;
            }
            preg_match('/ERROR:\s+(.*?)(?:\n|$)/', $e->getMessage(), $m);
            preg_match('/HINT:\s+(\w+)/', $e->getMessage(), $h);
            throw ValidationException::withMessages([$h[1] ?? $fallbackField => $m[1] ?? 'Data tidak valid.']);
        }
    }
}

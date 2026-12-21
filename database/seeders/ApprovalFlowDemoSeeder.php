<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
use App\Models\CompanyDetail;
use App\Models\Role;
use App\Models\Tracking;
use App\Models\TrackingDetail;
use App\Models\Trackset;
use App\Models\TracksetDetail;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Sample use cases (external partners, approval steps):
 *
 *  1. Tracking Tagihan Supplier   PT Kuda Liar (external, under AJL) -> AJL branch Depok
 *     Supplier -> Arista Admin (approve / reject to step 1) -> Accounting -> Finance -> Completed
 *  2. Tracking Penagihan Customer PT Grab (external, under AEN) -> AEN branch BSD
 *     Estimasi (from ADMS) -> SA -> Customer Head Office (approve / reject to step 2) -> SA -> SA
 *     -> Customer Head Office (approve / reject to step 4) -> Finance -> Completed
 *
 * The track sets belong to the external company; the work is done at an internal branch
 * (trackings.ars_branch_id). Internal staff see it through their branch, the partner through
 * its own company.
 *
 * Users (password SEED_USER_PASSWORD, default Arista@2026):
 *   KDL01 Supplier (PT Kuda Liar)           ADM01 Arista Admin  (AJL Depok)
 *   ACC01 Accounting (AJL Depok)            FIN01 Finance       (AJL + AEN, head office)
 *   SA01  Service Advisor (AEN BSD)         CSHO01 Customer Head Office (PT Grab)
 *
 * Runs once: skipped when PT Kuda Liar already exists.
 */
class ApprovalFlowDemoSeeder extends Seeder
{
    public function run(): void
    {
        $aen = Company::where('code', 'AEN')->first();
        $ajl = Company::where('code', 'AJL')->first();
        if (! $aen || ! $ajl || Company::where('code', 'KDL')->exists()) {
            return;
        }

        DB::transaction(function () use ($aen, $ajl) {
            // --- partners (external) and the internal branches doing the work
            $kdl = $this->company('KDL', 'PT Kuda Liar', $ajl);   // partner of AJL (company_details)
            $grb = $this->company('GRB', 'PT Grab', $aen);        // partner of AEN
            $depok = $this->branch($ajl, 'DPK', 'Cabang Depok', 'Jl. Margonda Raya No. 100, Depok');
            $bsd = $this->branch($aen, 'BSD', 'Cabang BSD', 'Jl. Pahlawan Seribu, BSD City, Tangerang Selatan');
            $ajlHo = Branch::where('company_id', $ajl->id)->where('is_ho', true)->first();
            $aenHo = Branch::where('company_id', $aen->id)->where('is_ho', true)->first();

            // --- roles, as in the use-case picture
            $view = ['dashboard.view', 'tracking.view', 'tracking.update'];
            $supplier = $this->role('Supplier', Role::ACCESS_OWN, [...$view, 'tracking.create']);
            $admin = $this->role('Arista Admin', Role::ACCESS_BRANCH, $view);
            $accounting = $this->role('Accounting', Role::ACCESS_BRANCH, $view);
            $finance = $this->role('Finance', Role::ACCESS_COMPANY, $view);
            $sa = $this->role('Service Advisor', Role::ACCESS_BRANCH, [...$view, 'tracking.create']);
            $cho = $this->role('Customer Head Office', Role::ACCESS_COMPANY, $view);

            // --- users
            $kdl01 = $this->user('KDL01', 'Kuda Liar Supplier', User::TYPE_EXTERNAL, [[$kdl, $supplier, null]]);
            $adm01 = $this->user('ADM01', 'Arista Admin Depok', User::TYPE_INTERNAL, [[$ajl, $admin, $depok]]);
            $this->user('ACC01', 'Accounting Depok', User::TYPE_INTERNAL, [[$ajl, $accounting, $depok]]);
            $this->user('FIN01', 'Fajar Finance', User::TYPE_INTERNAL, [[$ajl, $finance, $ajlHo], [$aen, $finance, $aenHo]]);
            $sa01 = $this->user('SA01', 'Sari Service Advisor', User::TYPE_INTERNAL, [[$aen, $sa, $bsd]]);
            $this->user('CSHO01', 'Citra Customer HO', User::TYPE_EXTERNAL, [[$grb, $cho, null]]);

            // --- use case 1: Tracking Tagihan Supplier (PT Kuda Liar)
            $uc1 = $this->trackset($kdl, 'Tracking Tagihan Supplier', $adm01, [
                ['Start Penagihan & Upload Dokumen', 'task', [$supplier], null, true],
                ['Validasi Dokumen', 'approval', [$admin], 1, false],
                ['Proses Accounting', 'task', [$accounting], null, false],
                ['Pencairan & Upload Bukti Transfer', 'task', [$finance], null, true],
                ['Completed', 'final', [], null, false],
            ]);

            // --- use case 2: Tracking Penagihan Customer (PT Grab)
            $uc2 = $this->trackset($grb, 'Tracking Penagihan Customer', $sa01, [
                ['Input Estimasi Perbaikan Kendaraan', 'system', [$sa], null, false],
                ['Proses Verifikasi Info Unit, Driver & Plan Pekerjaan', 'task', [$sa], null, true],
                ['Validasi Data', 'approval', [$cho], 2, false],
                ['Start Pengerjaan', 'task', [$sa], null, false],
                ['Penagihan & Upload Dokumen', 'task', [$sa], null, true],
                ['Validasi Dokumen', 'approval', [$cho], 4, false],
                ['Pencairan & Upload Bukti Transfer', 'task', [$finance], null, true],
                ['Completed', 'final', [], null, false],
            ]);

            // --- one sample tracking each (UC1 has no document: create one in the app as KDL01
            //     to try the upload; UC2 is what ADMS Bengkel would send)
            $this->tracking($uc2, $bsd, $sa01, $sa01, 'ADMS', [
                'vin' => 'LGXCE4CB0P0123456', 'engine_number' => 'TZ200XS0123456', 'plate_number' => 'B 1234 GRB',
                'reference_no' => 'ADMS-BKL-2612-0001', 'brand' => 'BYD', 'unit_type' => 'Atto 3',
                'customer_name' => 'PT Grab Teknologi Indonesia', 'customer_address' => 'Jl. Kuningan Barat, Jakarta Selatan',
            ], 'Estimasi perbaikan dari ADMS Bengkel.');
            $this->tracking($uc1, $depok, $kdl01, null, 'ARS', [
                'vin' => 'KDL-INV-2612-001', 'engine_number' => '-', 'plate_number' => '-',
                'reference_no' => 'INV/KDL/2612/001', 'brand' => 'BYD', 'unit_type' => 'Seal',
                'customer_name' => 'PT Kuda Liar',
            ], 'Tagihan supplier dibuat.');
        });
    }

    /** An external partner company with an HO branch, linked to the internal company $partnerOf. */
    private function company(string $code, string $name, Company $partnerOf): Company
    {
        $company = Company::create(['code' => $code, 'name' => $name, 'company_type' => 'external']);
        CompanyDetail::create(['company_id' => $partnerOf->id, 'partner_company_id' => $company->id, 'is_active' => true]);
        Branch::create(['company_id' => $company->id, 'short_name' => 'HO', 'branch_name' => 'Head Office',
            'address' => null, 'is_ho' => true, 'branch_type' => Branch::TYPE_EXTERNAL]);

        return $company;
    }

    private function branch(Company $company, string $short, string $name, string $address): Branch
    {
        return Branch::firstOrCreate(['company_id' => $company->id, 'short_name' => $short], [
            'branch_name' => $name, 'address' => $address, 'is_ho' => false, 'branch_type' => Branch::TYPE_INTERNAL,
        ]);
    }

    private function role(string $name, string $access, array $permissions): Role
    {
        $role = Role::firstOrCreate(['name' => $name], ['tracking_access' => $access]);
        $role->forceFill(['tracking_access' => $access])->save();
        foreach (array_unique($permissions) as $p) {
            $role->permissions()->firstOrCreate(['permission' => $p]);
        }

        return $role;
    }

    /** @param array<int, array{0: Company, 1: Role, 2: ?Branch}> $memberships */
    private function user(string $username, string $name, string $type, array $memberships): User
    {
        $user = User::firstOrCreate(['username' => $username], [
            'name' => $name,
            'email' => strtolower($username) . '@arista.test',
            'password' => Hash::make(env('SEED_USER_PASSWORD', 'Arista@2026')),
            'user_type' => $type,
            'is_active' => true,
        ]);
        foreach ($memberships as [$company, $role, $branch]) {
            UserDetail::firstOrCreate(['user_id' => $user->id, 'company_id' => $company->id], [
                'role_id' => $role->id,
                'branch_id' => $branch?->id,
            ]);
        }

        return $user;
    }

    /** @param array<int, array{0: string, 1: string, 2: Role[], 3: ?int, 4: bool}> $steps  [name, type, roles, rejectToSequence, requiresAttachment] */
    private function trackset(Company $company, string $name, User $creator, array $steps): Trackset
    {
        $trackset = Trackset::create(['company_id' => $company->id, 'name' => $name, 'is_active' => true]);
        $bySequence = [];
        foreach ($steps as $i => [$action, $type, $roles, $rejectTo, $file]) {
            $bySequence[$i + 1] = TracksetDetail::create([
                'trackset_id' => $trackset->id,
                'sequence' => $i + 1,
                'action' => $action,
                'step_type' => $type,
                'reject_to_detail_id' => $rejectTo ? $bySequence[$rejectTo]->id : null,
                'requires_attachment' => $file,
                'allowed_roles' => array_map(fn (Role $r) => $r->id, $roles),
                'created_by' => $creator->id,
            ]);
        }

        return $trackset;
    }

    /** A tracking on the first step, numbered like save_tracking() does (company + branch). */
    private function tracking(Trackset $trackset, Branch $branch, User $creator, ?User $assignee, string $source, array $data, string $note): void
    {
        $first = $trackset->details()->first();
        $hasGenerator = DB::selectOne("SELECT to_regprocedure('public.generate_trc_number(bigint,bigint,character varying,date)') IS NOT NULL AS ok")->ok;
        $trc = $hasGenerator
            ? DB::selectOne('SELECT public.generate_trc_number(?, ?, ?) AS n', [$branch->company_id, $branch->id, $source])->n
            : null;   // the trackings trigger numbers it

        $tracking = Tracking::create($data + [
            'company_id' => $trackset->company_id,
            'ars_branch_id' => $branch->id,
            'trackset_id' => $trackset->id,
            'current_detail_id' => $first->id,
            'trc_number' => $trc,
            'assigned_to' => $assignee?->id,
            'created_by' => $creator->id,
            'updated_by' => $creator->id,
        ]);
        TrackingDetail::create([
            'tracking_id' => $tracking->id,
            'trackset_detail_id' => $first->id,
            'action' => TrackingDetail::ACTION_ADVANCE,
            'notes' => $note,
            'created_by' => $creator->id,
        ]);
    }
}

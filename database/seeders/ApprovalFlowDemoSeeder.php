<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Company;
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
 * Demo of a track set with approval steps (company AEN):
 * Estimasi (from ADMS Bengkel) -> SA submits -> Customer HO approves / rejects -> ...
 *
 * Users (password SEED_USER_PASSWORD, default Arista@2026):
 *   SA01 Service Advisor, CSHO01 Customer HO (external), FIN01 Finance.
 * Runs once: skipped when the track set already exists.
 */
class ApprovalFlowDemoSeeder extends Seeder
{
    private const TRACKSET = 'Perbaikan Kendaraan';

    public function run(): void
    {
        $company = Company::where('code', 'AEN')->first();
        if (! $company || Trackset::where('company_id', $company->id)->where('name', self::TRACKSET)->exists()) {
            return;
        }

        DB::transaction(function () use ($company) {
            $admin = Role::where('name', 'Administrator')->first();
            $sa = $this->role('Service Advisor', ['dashboard.view', 'tracking.view', 'tracking.create', 'tracking.update']);
            // NOTE: external users have no visibility rule yet (assigned/created only), so the demo
            // Customer HO and Finance roles see all trackings of the company. Replace this once
            // external users are linked to branches.
            $cs = $this->role('Customer HO', ['tracking.view', 'tracking.update', 'tracking.all_access']);
            $fin = $this->role('Finance', ['dashboard.view', 'tracking.view', 'tracking.update', 'tracking.all_access']);

            $saUser = $this->user('SA01', 'Sari Advisor', User::TYPE_INTERNAL, $company, $sa);
            $this->user('CSHO01', 'Citra Customer HO', User::TYPE_EXTERNAL, $company, $cs);
            $this->user('FIN01', 'Fajar Finance', User::TYPE_INTERNAL, $company, $fin);

            $trackset = Trackset::create(['company_id' => $company->id, 'name' => self::TRACKSET, 'is_active' => true]);
            $internal = array_values(array_filter([$sa->id, $admin?->id]));

            $step = fn (int $seq, string $name, string $type, array $roles = [], ?TracksetDetail $rejectTo = null, bool $file = false) =>
                TracksetDetail::create([
                    'trackset_id' => $trackset->id,
                    'sequence' => $seq,
                    'action' => $name,
                    'step_type' => $type,
                    'reject_to_detail_id' => $rejectTo?->id,
                    'requires_attachment' => $file,
                    'allowed_roles' => $roles,
                    'created_by' => $saUser->id,
                ]);

            $s1 = $step(1, 'Estimasi Perbaikan', TracksetDetail::TYPE_SYSTEM);
            $s2 = $step(2, 'Verifikasi Unit & Plan Pekerjaan', TracksetDetail::TYPE_TASK, $internal, null, true);
            $step(3, 'Validasi Data', TracksetDetail::TYPE_APPROVAL, [$cs->id], $s2);
            $s4 = $step(4, 'Start Pengerjaan', TracksetDetail::TYPE_TASK, $internal);
            $step(5, 'Penagihan & Upload Dokumen', TracksetDetail::TYPE_TASK, $internal, null, true);
            $step(6, 'Validasi Dokumen', TracksetDetail::TYPE_APPROVAL, [$cs->id], $s4);
            $step(7, 'Pencairan & Bukti Transfer', TracksetDetail::TYPE_TASK, array_values(array_filter([$fin->id, $admin?->id])), null, true);
            $step(8, 'Completed', TracksetDetail::TYPE_FINAL);

            // One tracking as if it just came in from ADMS Bengkel
            $tracking = Tracking::create([
                'company_id' => $company->id,
                'branch_id' => Branch::where('company_id', $company->id)->where('short_name', 'CKR')->value('id'),
                'trackset_id' => $trackset->id,
                'current_detail_id' => $s1->id,
                'vin' => 'SEAL099001',
                'engine_number' => 'TZ200XS099001',
                'plate_number' => 'B 7701 KLM',
                'reference_no' => 'ADMS-BKL-0001',
                'brand' => 'BYD',
                'unit_type' => 'Seal',
                'unit_color' => null,
                'customer_name' => 'PT Mitra Armada',
                'customer_address' => 'Jl. Danau Sunter Utara, Jakarta Utara',
                'assigned_to' => $saUser->id,
                'created_by' => $saUser->id,
                'updated_by' => $saUser->id,
            ]);
            TrackingDetail::create([
                'tracking_id' => $tracking->id,
                'trackset_detail_id' => $s1->id,
                'action' => TrackingDetail::ACTION_ADVANCE,
                'notes' => 'Estimasi perbaikan dari ADMS Bengkel.',
                'created_by' => $saUser->id,
            ]);
        });
    }

    private function role(string $name, array $permissions): Role
    {
        $role = Role::firstOrCreate(['name' => $name]);
        foreach ($permissions as $p) {
            $role->permissions()->firstOrCreate(['permission' => $p]);
        }

        return $role;
    }

    private function user(string $username, string $name, string $type, Company $company, Role $role): User
    {
        $user = User::firstOrCreate(['username' => $username], [
            'name' => $name,
            'email' => strtolower($username) . '@arista.test',
            'password' => Hash::make(env('SEED_USER_PASSWORD', 'Arista@2026')),
            'user_type' => $type,
            'is_active' => true,
        ]);
        UserDetail::firstOrCreate(['user_id' => $user->id, 'company_id' => $company->id], ['role_id' => $role->id]);

        return $user;
    }
}

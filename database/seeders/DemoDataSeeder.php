<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use App\Models\Role;
use App\Models\Tracking;
use App\Models\TrackingAttachment;
use App\Models\TrackingDetail;
use App\Models\Trackset;
use App\Models\TracksetDetail;
use App\Models\User;
use App\Models\UserDetail;
use App\Support\DemoData;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Moves the UI prototype's demo data (App\Support\DemoData) into the database.
 *
 * Every demo user gets the password from SEED_USER_PASSWORD in .env
 * (default "Arista@2026"). Change it before using the data anywhere real.
 */
class DemoDataSeeder extends Seeder
{
    /** Menu names in DemoData => permission keys stored in role_permission. */
    private const MENU_PERMISSIONS = [
        'Dashboard' => ['dashboard.view'],
        'Tracking' => ['tracking.view'],
        'Report' => ['report.view', 'report.export'],
        'Config User' => ['config.user', 'config.company'],   // user admins also manage companies + partner links
        'Config Role' => ['config.role'],
        'Config Trackset' => ['config.trackset'],
    ];

    /** Steps for the track sets that DemoData only gives a step count for. */
    private const EXTRA_STEPS = [
        'Logistic Delivery' => ['Open', 'Picking', 'In Transit', 'Delivered', 'Finish'],
        'Body & Paint' => ['Open', 'Estimasi', 'Bongkar', 'Body Repair', 'Painting', 'Quality Check', 'Finish'],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $companies = $this->seedCompanies();
            $roles = $this->seedRoles();
            $users = $this->seedUsers($companies, $roles);
            $branches = $this->seedAreasAndBranches($companies, $users);
            // Memberships were created before the branches existed. The demo trackings are at
            // Cikarang (CKR), so the demo users work there (company-level roles see all anyway)
            DB::statement("UPDATE users_detail ud SET branch_id = b.id FROM branches b
                WHERE ud.branch_id IS NULL AND b.company_id = ud.company_id AND b.short_name = 'CKR'");
            $steps = $this->seedTracksets($companies, $roles, $users);
            $this->seedTrackings($companies, $users, $steps, $branches);
        });
    }

    /** @return array<string, Company> keyed by code */
    private function seedCompanies(): array
    {
        $out = [];
        foreach (DemoData::companies() as $c) {
            $out[$c['short']] = Company::create(['code' => $c['short'], 'name' => $c['name']]);
        }

        return $out;
    }

    /** @return array<string, Role> keyed by name */
    private function seedRoles(): array
    {
        $out = [];
        foreach (DemoData::roles() as $r) {
            // allAccess: Administrator sees the whole company; Supervisor everything at their branch
            $role = Role::create([
                'name' => $r['name'],
                'tracking_access' => $r['allAccess']
                    ? ($r['allowDelete'] ? Role::ACCESS_COMPANY : Role::ACCESS_BRANCH)
                    : Role::ACCESS_OWN,
            ]);

            $permissions = [];
            foreach ($r['menus'] as $menu) {
                $permissions = array_merge($permissions, self::MENU_PERMISSIONS[$menu] ?? []);
            }
            // Role flags become permissions, since roles only store a name
            if (in_array('tracking.view', $permissions, true) && !$r['viewOnly']) {
                $permissions[] = 'tracking.create';
                $permissions[] = 'tracking.update';
            }
            if ($r['allowDelete']) {
                $permissions[] = 'tracking.delete';
            }
            if ($r['isLogistic']) {
                $permissions[] = 'tracking.logistic';
            }

            foreach (array_unique($permissions) as $permission) {
                $role->permissions()->create(['permission' => $permission]);
            }

            $out[$r['name']] = $role;
        }

        return $out;
    }

    /**
     * @param  array<string, Company>  $companies
     * @param  array<string, Role>  $roles
     * @return array<string, User> keyed by username
     */
    private function seedUsers(array $companies, array $roles): array
    {
        $password = Hash::make(env('SEED_USER_PASSWORD', 'Arista@2026'));
        $out = [];

        foreach (DemoData::users() as $u) {
            $user = User::create([
                'username' => $u['username'],
                'name' => $u['name'],
                'email' => strtolower($u['username']) . '@arista.test',
                'password' => $password,
                'user_type' => User::TYPE_INTERNAL,
                'is_active' => true,
            ]);

            UserDetail::create([
                'user_id' => $user->id,
                'company_id' => $companies[$u['company']]->id,
                'role_id' => $roles[$u['role']]->id,
            ]);

            $out[$u['username']] = $user;
        }

        // The logged-in demo user belongs to every company, with a different role in each
        $main = $out[DemoData::user()['username']];
        foreach (DemoData::companies() as $c) {
            $exists = UserDetail::where('user_id', $main->id)->where('company_id', $companies[$c['short']]->id)->exists();
            if (!$exists) {
                UserDetail::create([
                    'user_id' => $main->id,
                    'company_id' => $companies[$c['short']]->id,
                    'role_id' => $roles[$c['role']]->id,
                ]);
            }
        }

        return $out;
    }

    /**
     * @return array<string, array<int, TracksetDetail>> steps per track set name, keyed by sequence
     */
    private function seedTracksets(array $companies, array $roles, array $users): array
    {
        $creator = $users[DemoData::user()['username']];
        $hoRoles = [$roles['Administrator']->id, $roles['Supervisor']->id];
        $workRoles = array_merge($hoRoles, [$roles['Mekanik']->id, $roles['Logistic']->id]);
        $out = [];

        foreach (DemoData::trackSets() as $ts) {
            $trackset = Trackset::create([
                'company_id' => $companies[$ts['company']]->id,
                'name' => $ts['name'],
                'is_active' => true,
            ]);

            // The PDI track set uses DemoData's full step list; the others use EXTRA_STEPS
            $steps = isset(self::EXTRA_STEPS[$ts['name']])
                ? array_map(
                    fn($label, $i) => ['ord' => $i + 1, 'label' => $label, 'trigger_by_ho' => $label === 'Finish'],
                    self::EXTRA_STEPS[$ts['name']],
                    array_keys(self::EXTRA_STEPS[$ts['name']])
                )
                : DemoData::statuses();

            foreach ($steps as $s) {
                $out[$ts['name']][$s['ord']] = TracksetDetail::create([
                    'trackset_id' => $trackset->id,
                    'sequence' => $s['ord'],
                    'action' => $s['label'],
                    'allowed_roles' => $s['trigger_by_ho'] ? $hoRoles : $workRoles,
                    'created_by' => $creator->id,
                ]);
            }
        }

        return $out;
    }

    /** Same areas and branches for every demo company. */
    private const AREAS = [
        ['code' => 'JKT', 'area_name' => 'DKI Jakarta', 'short_name' => 'Jakarta'],
        ['code' => 'JBR', 'area_name' => 'Jawa Barat', 'short_name' => 'Jabar'],
    ];

    private const BRANCHES = [
        ['short_name' => 'HO', 'branch_name' => 'Head Office', 'address' => 'Jl. Gatot Subroto Kav. 52, Jakarta Selatan', 'is_ho' => true, 'branch_type' => Branch::TYPE_INTERNAL],
        ['short_name' => 'CKR', 'branch_name' => 'Cabang Cikarang', 'address' => 'Kawasan Industri Jababeka, Cikarang', 'is_ho' => false, 'branch_type' => Branch::TYPE_INTERNAL],
        ['short_name' => 'BKS', 'branch_name' => 'Cabang Bekasi', 'address' => 'Jl. Ahmad Yani No. 10, Bekasi', 'is_ho' => false, 'branch_type' => Branch::TYPE_INTERNAL],
        ['short_name' => 'MTR', 'branch_name' => 'Dealer Mitra Sunter', 'address' => 'Jl. Danau Sunter Utara, Jakarta Utara', 'is_ho' => false, 'branch_type' => Branch::TYPE_EXTERNAL],
    ];

    /**
     * @return array<string, array<string, Branch>> company code => branch short name => branch
     */
    private function seedAreasAndBranches(array $companies, array $users): array
    {
        $creator = $users[DemoData::user()['username']];
        $out = [];

        foreach ($companies as $code => $company) {
            foreach (self::AREAS as $a) {
                Area::create($a + ['company_id' => $company->id, 'created_by' => $creator->id]);
            }
            foreach (self::BRANCHES as $b) {
                $out[$code][$b['short_name']] = Branch::create($b + ['company_id' => $company->id]);
            }
        }

        return $out;
    }

    private function seedTrackings(array $companies, array $users, array $steps, array $branches): void
    {
        $creator = $users[DemoData::user()['username']];

        // Oldest first, so the daily counters run in creation order
        $rows = DemoData::trackings();
        usort($rows, fn($a, $b) => strcmp($a['createdOn'], $b['createdOn']));

        foreach ($rows as $t) {
            $trackset = Trackset::where('name', $t['tracksetName'])->firstOrFail();
            $setSteps = $steps[$t['tracksetName']];
            // DemoData times are Jakarta time; store them in UTC like Laravel does
            $createdAt = Carbon::parse($t['createdOn'], 'Asia/Jakarta')->utc();
            $createdDate = Carbon::parse($t['createdOn'], 'Asia/Jakarta')->toDateString();
            $current = $setSteps[$t['status']['ord']];

            // Times for each finished step: a few hours apart, starting at creation
            $stepTime = fn(int $ord) => $createdAt->copy()->addHours(($ord - 1) * 5)->addMinutes($ord * 7);

            $tracking = new Tracking([
                'company_id' => $trackset->company_id,
                'ars_branch_id' => $branches[$trackset->company->code]['CKR']->id ?? null,
                'trackset_id' => $trackset->id,
                'current_detail_id' => $current->id,
                // Same generator the trigger uses, but dated on the demo creation day
                'trc_number' => DB::selectOne('SELECT next_trc_number(?, ?) AS n', [$trackset->company_id, $createdDate])->n,
                'vin' => substr($t['VIN'], -10), // vin is varchar(10)
                'plate_number' => $t['plateNbr'],
                'engine_number' => $t['noMachine'],
                'reference_no' => $t['referenceNo'],
                'brand' => 'BYD',
                'unit_type' => preg_replace('/^BYD /', '', $t['tipeUnit']), // master name, brand is its own column
                'unit_color' => $t['warnaUnit'],
                'customer_name' => $t['customerName'],
                'customer_address' => $t['customerAddr'],
                'customer_phone' => $t['customerTelp'],
                'assigned_to' => $users[$t['assignTo']]->id ?? null,
                'est_finish_date' => $t['estFinish'],
                'finished_at' => $t['isFinish'] ? $stepTime($t['status']['ord']) : null,
                'created_by' => $creator->id,
                'updated_by' => $creator->id,
            ]);
            $tracking->uuid = $t['uuid'];       // keep the demo URLs working
            $tracking->created_at = $createdAt;
            $tracking->updated_at = $stepTime($t['status']['ord']);
            $tracking->save();

            // History: one "advance" per step reached, oldest first
            $timeline = [];
            foreach (DemoData::timeline($t) as $item) {
                $timeline[$item['label']] = $item;
            }

            foreach ($setSteps as $ord => $step) {
                if ($ord > $t['status']['ord']) {
                    break;
                }
                $item = $timeline[$step->action] ?? null;

                $detail = TrackingDetail::create([
                    'tracking_id' => $tracking->id,
                    'trackset_detail_id' => $step->id,
                    'action' => TrackingDetail::ACTION_ADVANCE,
                    'notes' => $item['notes'] ?? null,
                    'created_by' => $users[$item['by'] ?? '']->id ?? $creator->id,
                    'created_at' => $stepTime($ord),
                ]);

                if (!empty($item['attachment'])) {
                    TrackingAttachment::create([
                        'tracking_detail_id' => $detail->id,
                        'disk' => 'local',
                        'path' => 'trackings/' . $tracking->uuid . '/' . $item['attachment'],
                        'original_name' => $item['attachment'],
                        'mime' => 'image/jpeg',
                        'size' => 245760,
                        'uploaded_by' => $detail->created_by,
                    ]);
                }
            }

            // Pending is an event, not a column
            if ($t['pending']) {
                TrackingDetail::create([
                    'tracking_id' => $tracking->id,
                    'trackset_detail_id' => $current->id,
                    'action' => TrackingDetail::ACTION_PENDING,
                    'notes' => 'Pending by ' . $t['pending'],
                    'created_by' => $tracking->assigned_to ?? $creator->id,
                    'created_at' => $stepTime($t['status']['ord'])->addHour(),
                ]);
            }
        }
    }
}

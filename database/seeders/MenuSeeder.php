<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

/**
 * Sidebar as it was hard-coded in layouts/partials/sidebar.blade.php.
 * Safe to run again: only missing rows are added, existing rows (and any
 * changes made to them later) are left alone.
 */
class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            ['title' => 'Dashboard', 'icon' => 'ti-layout-dashboard', 'route_name' => 'dashboard',
                'active_routes' => 'dashboard*', 'permissions' => ['dashboard.view']],
            ['title' => 'Tracking', 'icon' => 'ti-route', 'route_name' => 'tracking.index',
                'active_routes' => 'tracking.*', 'permissions' => ['tracking.view']],
            // Prototypes, hidden for now: set deleted = false to show them
            ['title' => 'Scan QR', 'icon' => 'ti-qrcode', 'route_name' => 'scanqr.index',
                'active_routes' => 'scanqr.*', 'permissions' => ['tracking.view'], 'deleted' => true],
            ['title' => 'Report', 'icon' => 'ti-file-analytics', 'route_name' => 'report.index',
                'active_routes' => 'report.*', 'permissions' => ['report.view'], 'deleted' => true],
            ['title' => 'EVCCID', 'icon' => 'ti-charging-pile', 'active_routes' => 'evccid.*', 'deleted' => true,
                'children' => [
                    ['title' => 'Register EVCCID', 'route_name' => 'evccid.index', 'active_routes' => 'evccid.index,evccid.show'],
                    ['title' => 'Campaign', 'route_name' => 'evccid.campaign', 'active_routes' => 'evccid.campaign,evccid.campaign.show'],
                    ['title' => 'Campaign Vehicle', 'route_name' => 'evccid.campaign_vehicle'],
                    ['title' => 'OTP Arista Power', 'route_name' => 'evccid.otp'],
                ]],
            ['title' => 'Configuration', 'icon' => 'ti-settings', 'active_routes' => 'configuration.*',
                'children' => [
                    ['title' => 'Master Company', 'route_name' => 'configuration.company',
                        'active_routes' => 'configuration.company*', 'permissions' => ['config.company']],
                    ['title' => 'Master User', 'route_name' => 'configuration.user',
                        'active_routes' => 'configuration.user*', 'permissions' => ['config.user']],
                    ['title' => 'Role Management', 'route_name' => 'configuration.role',
                        'active_routes' => 'configuration.role*', 'permissions' => ['config.role']],
                    ['title' => 'Track Set Management', 'route_name' => 'configuration.trackset',
                        'active_routes' => 'configuration.trackset*', 'permissions' => ['config.trackset']],
                ]],
        ];

        foreach ($items as $order => $item) {
            $parent = $this->add($item, null, ($order + 1) * 10);
            foreach ($item['children'] ?? [] as $childOrder => $child) {
                $this->add($child, $parent->id, ($childOrder + 1) * 10);
            }
        }

        Menu::clearCache();
    }

    private function add(array $item, ?int $parentId, int $sortOrder): Menu
    {
        unset($item['children']);

        $existing = Menu::where('parent_id', $parentId)
            ->whereRaw('lower(title) = lower(?)', [$item['title']])
            ->first();

        return $existing ?? Menu::create($item + [
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'deleted' => false,
        ]);
    }
}

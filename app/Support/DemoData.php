<?php

namespace App\Support;

/**
 * Static demo data for the UI prototype.
 * Replace each method with real queries when wiring the backend.
 */
class DemoData
{
    /** First row in $rows where $key equals $value, or null. */
    public static function find(array $rows, string $key, $value): ?array
    {
        foreach ($rows as $row) {
            if (($row[$key] ?? null) == $value) {
                return $row;
            }
        }

        return null;
    }

    public static function user(): array
    {
        return [
            'username' => 'PSTITD01',
            'full_name' => 'ANDREAS PRATAMA',
            'role_name' => 'Administrator',
            'branch_name' => 'Head Office',
            'company_id' => 11,
        ];
    }

    public static function companies(): array
    {
        return [
            ['id' => 11, 'name' => 'PT Arista Electric Nusantara', 'short' => 'AEN', 'role' => 'Administrator'],
            ['id' => 13, 'name' => 'PT Arista Jaya Lestari', 'short' => 'AJL', 'role' => 'Supervisor'],
            ['id' => 15, 'name' => 'PT Arista Auto Prima', 'short' => 'AAP', 'role' => 'Viewer'],
        ];
    }

    public static function currentCompany(): array
    {
        return self::companies()[0];
    }

    public static function trackSets(): array
    {
        return [
            ['id' => 34, 'name' => 'PDI Unit Baru', 'company' => 'AEN', 'steps' => 6],
            ['id' => 35, 'name' => 'Logistic Delivery', 'company' => 'AEN', 'steps' => 5],
            ['id' => 36, 'name' => 'Body & Paint', 'company' => 'AJL', 'steps' => 7],
        ];
    }

    /** Status steps of a track set (TrackSetDetail). */
    public static function statuses(): array
    {
        return [
            ['id' => 1, 'ord' => 1, 'label' => 'Open', 'color' => 'secondary', 'reverse' => false, 'attachment' => false, 'attachment_required' => false, 'trigger_by_ho' => false, 'description_required' => false],
            ['id' => 2, 'ord' => 2, 'label' => 'Penerimaan Unit', 'color' => 'blue', 'reverse' => true, 'attachment' => true, 'attachment_required' => true, 'trigger_by_ho' => false, 'description_required' => false],
            ['id' => 3, 'ord' => 3, 'label' => 'PDI', 'color' => 'azure', 'reverse' => true, 'attachment' => true, 'attachment_required' => false, 'trigger_by_ho' => false, 'description_required' => true],
            ['id' => 4, 'ord' => 4, 'label' => 'Washing', 'color' => 'cyan', 'reverse' => true, 'attachment' => false, 'attachment_required' => false, 'trigger_by_ho' => false, 'description_required' => false],
            ['id' => 5, 'ord' => 5, 'label' => 'Ready Delivery', 'color' => 'orange', 'reverse' => true, 'attachment' => true, 'attachment_required' => true, 'trigger_by_ho' => true, 'description_required' => false],
            ['id' => 6, 'ord' => 6, 'label' => 'Finish', 'color' => 'green', 'reverse' => false, 'attachment' => false, 'attachment_required' => false, 'trigger_by_ho' => true, 'description_required' => false],
        ];
    }

    public static function status(int $id): array
    {
        foreach (self::statuses() as $s) {
            if ($s['id'] === $id) {
                return $s;
            }
        }

        return self::statuses()[0];
    }

    public static function trackings(): array
    {
        $rows = [
            [2239, 'AEN/TRK/2612/0239', 'LGXCE4CB6R0012345', 'B 1234 KZT', 'Budi Santoso', 'BYD Atto 3', 'Ski White', 'TF-88120', 'REF-0912', 'RIZKY', 3, '2026-12-16', '2026-12-10 09:12', 'Menunggu part kaca film', null],
            [2238, 'AEN/TRK/2612/0238', 'LGXCE4CB2R0012399', 'B 2201 SJA', 'Siti Aminah', 'BYD Dolphin', 'Coral Pink', 'TF-88119', null, 'DIMAS', 2, '2026-12-15', '2026-12-10 08:40', null, null],
            [2237, 'AEN/TRK/2612/0237', 'LGXCE4CB9R0012011', 'B 9087 PQR', 'Hendra Wijaya', 'BYD Seal', 'Arctic Blue', 'TF-88117', 'REF-0907', 'RIZKY', 5, '2026-12-14', '2026-12-09 15:21', 'Siap kirim ke customer', null],
            [2236, 'AEN/TRK/2612/0236', 'LGXCE4CB1R0011987', 'B 7788 TUV', 'PT Sinar Logistik', 'BYD M6', 'Quartz Blue', 'TF-88115', null, 'ANGGA', 4, '2026-12-14', '2026-12-09 11:05', null, 'Part'],
            [2235, 'AEN/TRK/2612/0235', 'LGXCE4CB5R0011902', 'B 3321 WXY', 'Dewi Lestari', 'BYD Atto 3', 'Surf Blue', 'TF-88110', 'REF-0899', 'DIMAS', 6, '2026-12-12', '2026-12-08 10:44', 'Selesai', null],
            [2234, 'AEN/TRK/2612/0234', 'LGXCE4CB3R0011876', 'B 5512 ABC', 'Agus Salim', 'BYD Dolphin', 'Ski White', 'TF-88108', null, 'ANGGA', 3, '2026-12-13', '2026-12-08 09:02', 'Cek ulang charger', null],
            [2233, 'AEN/TRK/2612/0233', 'LGXCE4CB7R0011850', 'B 1009 DEF', 'Rina Marlina', 'BYD Seal', 'Atlantis Grey', 'TF-88101', 'REF-0890', 'RIZKY', 1, '2026-12-18', '2026-12-07 16:30', null, null],
            [2232, 'AEN/TRK/2612/0232', 'LGXCE4CB0R0011831', 'B 6645 GHI', 'Yusuf Maulana', 'BYD M6', 'Harbour Grey', 'TF-88097', null, 'DIMAS', 6, '2026-12-11', '2026-12-07 13:18', 'Selesai', null],
            [2231, 'AEN/TRK/2612/0231', 'LGXCE4CB8R0011815', 'B 2876 JKL', 'CV Maju Bersama', 'BYD Atto 3', 'Boulder Grey', 'TF-88094', 'REF-0885', 'ANGGA', 2, '2026-12-17', '2026-12-06 10:10', null, 'Customer'],
            [2230, 'AEN/TRK/2612/0230', 'LGXCE4CB4R0011799', 'B 4410 MNO', 'Fajar Nugroho', 'BYD Dolphin', 'Urban Grey', 'TF-88090', null, 'RIZKY', 5, '2026-12-13', '2026-12-06 08:55', null, null],
        ];

        $trackSet = self::trackSets()[0];

        return array_map(fn($r) => [
            'id' => $r[0],
            'uuid' => sprintf('9d1f%04x-7c2a-4b6e-9f10-%012x', $r[0], $r[0] * 7919),
            'docNbr' => $r[1],
            'VIN' => $r[2],
            'plateNbr' => $r[3],
            'customerName' => $r[4],
            'customerAddr' => 'Jl. Gatot Subroto No. ' . ($r[0] % 90 + 1) . ', Jakarta Selatan',
            'customerTelp' => '0812****' . substr((string) ($r[0] * 37), -4),
            'tipeUnit' => $r[5],
            'warnaUnit' => $r[6],
            'referenceTF' => $r[7],
            'referenceNo' => $r[8],
            'assignTo' => $r[9],
            'status' => self::status($r[10]),
            'estFinish' => $r[11],
            'createdOn' => $r[12],
            'keterangan' => $r[13],
            'pending' => $r[14],
            'noMachine' => 'TZ200XS' . substr($r[2], -6),
            'evccid' => $r[10] >= 5 ? 'EVCC' . substr($r[2], -8) : null,
            'fromLocation' => 'Gudang Cikarang',
            'tracksetName' => $trackSet['name'],
            'isFinish' => $r[10] === 6,
        ], $rows);
    }

    public static function tracking(int $id): array
    {
        foreach (self::trackings() as $t) {
            if ($t['id'] === $id) {
                return $t;
            }
        }

        return self::trackings()[0];
    }

    /** Timeline (TrackingDetail) for one tracking, newest first. */
    public static function timeline(array $tracking): array
    {
        $items = [];
        $day = 10;
        foreach (self::statuses() as $s) {
            if ($s['ord'] > $tracking['status']['ord']) {
                break;
            }
            $items[] = [
                'date' => sprintf('2026-12-%02d', $day),
                'time' => sprintf('%02d:%02d', 8 + $s['ord'], 15 * ($s['ord'] % 4)),
                'label' => $s['label'],
                'color' => $s['color'],
                'by' => $s['ord'] % 2 ? 'RIZKY' : 'DIMAS',
                'notes' => match ($s['label']) {
                    'Open' => 'Tracking dibuat dari scan QR.',
                    'Penerimaan Unit' => 'Unit diterima di bengkel, kondisi baik.',
                    'PDI' => 'Pengecekan PDI 120 poin selesai.',
                    'Washing' => 'Unit dicuci dan dibersihkan.',
                    'Ready Delivery' => 'Unit siap dikirim, dokumen lengkap.',
                    default => 'Tracking selesai.',
                },
                'attachment' => $s['attachment'] ? strtolower(str_replace(' ', '_', $s['label'])) . '.jpg' : null,
            ];
            $day += $s['ord'] % 2;
        }

        return array_reverse($items);
    }

    /**
     * Milestone view of a tracking: every status step of the track set with
     * its state (done / current / waiting), who did it and when.
     */
    public static function milestones(array $tracking): array
    {
        $done = [];
        foreach (self::timeline($tracking) as $item) {
            $done[$item['label']] = $item;
        }

        $steps = [];
        foreach (self::statuses() as $s) {
            $state = $s['ord'] < $tracking['status']['ord'] ? 'done'
                : ($s['ord'] == $tracking['status']['ord'] ? ($tracking['isFinish'] ? 'done' : 'current') : 'waiting');
            $item = $done[$s['label']] ?? null;
            $steps[] = [
                'ord' => $s['ord'],
                'label' => $s['label'],
                'state' => $state,
                'by' => $item['by'] ?? null,
                'at' => $item ? $item['date'] . ' ' . $item['time'] : null,
                'notes' => $item['notes'] ?? null,
            ];
        }

        return $steps;
    }

    public static function team(): array
    {
        return [
            'name' => 'Tim Mekanik A',
            'members' => [
                ['username' => 'RIZKY', 'name' => 'Rizky Ramadhan'],
                ['username' => 'DIMAS', 'name' => 'Dimas Saputra'],
                ['username' => 'ANGGA', 'name' => 'Angga Kurniawan'],
            ],
        ];
    }

    public static function panels(): array
    {
        return [
            ['position' => 'Kaca Depan', 'profilm' => 'V-Kool VK40', 'installer' => 'ANGGA'],
            ['position' => 'Kaca Samping', 'profilm' => 'V-Kool VK70', 'installer' => 'ANGGA'],
        ];
    }

    public static function brands(): array
    {
        return ['BYD', 'Denza', 'Wuling', 'Chery'];
    }

    public static function unitTypes(): array
    {
        return ['BYD Atto 3', 'BYD Dolphin', 'BYD Seal', 'BYD M6', 'BYD Sealion 7'];
    }

    public static function colors(): array
    {
        return ['Ski White', 'Surf Blue', 'Boulder Grey', 'Coral Pink', 'Arctic Blue', 'Atlantis Grey'];
    }

    public static function pendingOptions(): array
    {
        return ['Part', 'Customer', 'Dokumen', 'Lainnya'];
    }

    public static function users(): array
    {
        return [
            ['id' => 1, 'username' => 'PSTITD01', 'name' => 'Andreas Pratama', 'company' => 'AEN', 'branch' => 'Head Office', 'role' => 'Administrator', 'isHO' => true],
            ['id' => 2, 'username' => 'RIZKY', 'name' => 'Rizky Ramadhan', 'company' => 'AEN', 'branch' => 'Cabang Cikarang', 'role' => 'Mekanik', 'isHO' => false],
            ['id' => 3, 'username' => 'DIMAS', 'name' => 'Dimas Saputra', 'company' => 'AEN', 'branch' => 'Cabang Cikarang', 'role' => 'Mekanik', 'isHO' => false],
            ['id' => 4, 'username' => 'ANGGA', 'name' => 'Angga Kurniawan', 'company' => 'AJL', 'branch' => 'Cabang Bekasi', 'role' => 'Supervisor', 'isHO' => false],
            ['id' => 5, 'username' => 'LOGI01', 'name' => 'Putri Handayani', 'company' => 'AEN', 'branch' => 'Head Office', 'role' => 'Logistic', 'isHO' => true],
            ['id' => 6, 'username' => 'VIEW01', 'name' => 'Bayu Setiawan', 'company' => 'AAP', 'branch' => 'Head Office', 'role' => 'Viewer', 'isHO' => true],
        ];
    }

    public static function roles(): array
    {
        return [
            ['id' => 1, 'name' => 'Administrator', 'allAccess' => true, 'isLogistic' => false, 'viewOnly' => false, 'allowDelete' => true, 'menus' => ['Dashboard', 'Tracking', 'Report', 'Config User', 'Config Role', 'Config Trackset']],
            ['id' => 2, 'name' => 'Supervisor', 'allAccess' => true, 'isLogistic' => false, 'viewOnly' => false, 'allowDelete' => false, 'menus' => ['Dashboard', 'Tracking', 'Report']],
            ['id' => 3, 'name' => 'Mekanik', 'allAccess' => false, 'isLogistic' => false, 'viewOnly' => false, 'allowDelete' => false, 'menus' => ['Tracking']],
            ['id' => 4, 'name' => 'Logistic', 'allAccess' => false, 'isLogistic' => true, 'viewOnly' => false, 'allowDelete' => false, 'menus' => ['Tracking']],
            ['id' => 5, 'name' => 'Viewer', 'allAccess' => false, 'isLogistic' => false, 'viewOnly' => true, 'allowDelete' => false, 'menus' => ['Dashboard', 'Tracking']],
        ];
    }

    public static function menus(): array
    {
        return ['Dashboard', 'Tracking', 'Report', 'Config User', 'Config Role', 'Config Trackset'];
    }

    public static function evccids(): array
    {
        return [
            ['vin' => 'LGXCE4CB9R0012011', 'evccid' => 'EVCC0012011', 'brand' => 'BYD', 'description' => 'BYD Seal - Hendra Wijaya', 'createdBy' => 'LOGI01', 'createdOn' => '2026-12-09 15:40'],
            ['vin' => 'LGXCE4CB5R0011902', 'evccid' => 'EVCC0011902', 'brand' => 'BYD', 'description' => 'BYD Atto 3 - Dewi Lestari', 'createdBy' => 'LOGI01', 'createdOn' => '2026-12-08 11:02'],
            ['vin' => 'LGXCE4CB0R0011831', 'evccid' => 'EVCC0011831', 'brand' => 'BYD', 'description' => 'BYD M6 - Yusuf Maulana', 'createdBy' => 'PSTITD01', 'createdOn' => '2026-12-07 14:00'],
            ['vin' => 'LGXCE4CB4R0011799', 'evccid' => 'EVCC0011799', 'brand' => 'BYD', 'description' => 'BYD Dolphin - Fajar Nugroho', 'createdBy' => 'LOGI01', 'createdOn' => '2026-12-06 09:30'],
        ];
    }

    public static function chargingSessions(): array
    {
        return [
            ['station' => 'Arista Power SCBD', 'chargepoint' => 'AP-SCBD-01', 'connector' => 'CCS2 #1', 'status' => 'Completed', 'wh' => 32450, 'start' => '2026-12-12 08:10', 'stop' => '2026-12-12 08:52'],
            ['station' => 'Arista Power Kelapa Gading', 'chargepoint' => 'AP-KG-03', 'connector' => 'CCS2 #2', 'status' => 'Completed', 'wh' => 18200, 'start' => '2026-12-10 19:05', 'stop' => '2026-12-10 19:38'],
            ['station' => 'Arista Power SCBD', 'chargepoint' => 'AP-SCBD-02', 'connector' => 'CCS2 #1', 'status' => 'Charging', 'wh' => 6400, 'start' => '2026-12-14 13:55', 'stop' => null],
        ];
    }

    public static function campaigns(): array
    {
        return [
            ['id' => 1, 'name' => 'BYD Free Charging 2026', 'vehicles' => 128, 'start' => '2026-01-01', 'end' => '2026-12-31'],
            ['id' => 2, 'name' => 'Arista Power Loyalty Q4', 'vehicles' => 46, 'start' => '2026-10-01', 'end' => '2026-12-31'],
            ['id' => 3, 'name' => 'Launch Promo Sealion 7', 'vehicles' => 12, 'start' => '2026-11-15', 'end' => '2027-02-15'],
        ];
    }

    public static function campaignSummary(): array
    {
        return [
            ['vin' => 'LGXCE4CB9R0012011', 'count' => 14, 'wh' => 402300],
            ['vin' => 'LGXCE4CB5R0011902', 'count' => 9, 'wh' => 251900],
            ['vin' => 'LGXCE4CB0R0011831', 'count' => 6, 'wh' => 166450],
        ];
    }

    public static function dashboard(): array
    {
        $counts = [1 => 18, 2 => 24, 3 => 31, 4 => 9, 5 => 12, 6 => 342];
        $cards = [];
        foreach (self::statuses() as $s) {
            $cards[] = $s + ['total' => $counts[$s['id']]];
        }

        return [
            'cards' => $cards,
            'wip' => 24 + 31 + 9 + 12,
            'done' => 342,
            'total' => array_sum($counts),
        ];
    }
}

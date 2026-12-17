<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            MasterDataSeeder::class,
            MenuSeeder::class,
            DemoDataSeeder::class,
            ApprovalFlowDemoSeeder::class,
        ]);

        // Demo history is not news: don't turn it into notifications
        \App\Models\NotificationOutbox::markAllProcessed();
    }
}

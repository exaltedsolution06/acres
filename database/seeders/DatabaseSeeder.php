<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            FeatureSeeder::class,
            PackageSeeder::class,
            CatalogSeeder::class,
            NotificationSettingSeeder::class,
            BillingSeeder::class,
        ]);

        // Starter SEO content. Skipped in automated tests, which create their own pages.
        if (! app()->environment('testing')) {
            $this->call(PropNexaContentSeeder::class);
        }
    }
}

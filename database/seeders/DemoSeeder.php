<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyCategory;
use App\Models\Requirement;
use App\Models\User;
use App\Services\RoleService;
use Illuminate\Database\Seeder;

/**
 * Sample people and listings for a first look and for smoke testing: php artisan db:seed --class=DemoSeeder
 * Refuses to run in production. All demo accounts use the password "Password123".
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to create demo accounts in production.');

            return;
        }

        $roles = app(RoleService::class);
        $people = [
            'owner@demo.test' => ['Demo Owner', ['owner'], '9000000101'],
            'tenant@demo.test' => ['Demo Tenant', ['tenant', 'buyer'], '9000000102'],
            'broker@demo.test' => ['Demo Broker', ['broker', 'owner'], '9000000103'],
        ];
        $users = [];

        foreach ($people as $email => [$name, $userRoles, $mobile]) {
            $users[$email] = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'Password123', 'mobile' => $mobile,
                'email_verified_at' => now(), 'mobile_verified_at' => now(), 'status' => 'active',
            ]);

            $users[$email]->forceFill(['email_verified_at' => $users[$email]->email_verified_at ?? now()])->save();

            foreach ($userRoles as $role) {
                $roles->assign($users[$email], $role);
            }
        }

        $owner = $users['owner@demo.test'];
        $broker = $users['broker@demo.test'];
        $categories = PropertyCategory::whereIn('slug', ['apartment-flat', 'independent-house', 'villa', 'office-space'])->get()->keyBy('slug');
        $localities = Location::where('type', 'locality')->with('parent')->get();

        if ($localities->isEmpty() || $categories->isEmpty()) {
            $this->command?->warn('Run the main seeders first: php artisan db:seed');

            return;
        }

        $n = 0;

        foreach ($localities as $locality) {
            foreach ([['sell', 'apartment-flat', 2, 6500000], ['rent', 'apartment-flat', 3, 22000]] as [$purpose, $category, $bhk, $amount]) {
                $n++;
                $poster = $n % 3 === 0 ? $broker : $owner;

                Property::firstOrCreate(['title' => "{$bhk} BHK apartment in {$locality->name}, {$locality->parent->name} (demo {$n})"], [
                    'user_id' => $poster->id, 'posted_by' => $poster->is($broker) ? 'broker' : 'owner',
                    'category_id' => $categories[$category]->id, 'purpose' => $purpose,
                    'description' => 'Sample listing created by the demo seeder: a bright, well maintained home with good connectivity, a quiet street and everyday needs nearby.',
                    'availability' => 'ready_to_move', 'price' => $purpose === 'sell' ? $amount + $n * 150000 : null,
                    'monthly_rent' => $purpose === 'rent' ? $amount + $n * 500 : null, 'bhk' => $bhk, 'bedrooms' => $bhk, 'bathrooms' => 2,
                    'carpet_area' => 700 + $n * 40, 'floor_number' => $n % 9, 'total_floors' => 10, 'furnishing' => ['unfurnished', 'semi_furnished', 'furnished'][$n % 3],
                    'city_id' => $locality->parent_id, 'locality_id' => $locality->id, 'pin_code' => $locality->pin_code,
                    'address' => "Demo address {$n}, {$locality->name}", 'status' => 'published', 'published_at' => now()->subDays($n), 'expires_at' => now()->addDays(60),
                ]);
            }
        }

        $tenant = $users['tenant@demo.test'];
        $city = Location::where('seo_slug', 'kolkata')->first();

        if ($city) {
            Requirement::firstOrCreate(['user_id' => $tenant->id, 'title' => '2 BHK for rent in Kolkata (demo)'], [
                'role' => 'tenant', 'purpose' => 'rent', 'city_id' => $city->id, 'budget_max' => 25000, 'bhk' => 2,
                'status' => 'active', 'expires_at' => now()->addDays(30),
            ]);
        }

        $this->command?->info('Demo data ready. Log in as owner@demo.test, tenant@demo.test or broker@demo.test (password: Password123).');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Property;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class SmokeAllRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_get_route_renders(): void
    {
        $this->seed();
        $this->seed(DemoSeeder::class);
        $user = User::where('email', 'owner@demo.test')->first();
        $admin = Admin::create(['name' => 'Boss', 'email' => 'boss@example.com', 'password' => 'a-long-password-1', 'role' => 'super_admin', 'is_active' => true]);
        $p = Property::first();

        $subs = ['slug' => $p->slug, 'property' => $p->slug, 'verb' => 'buy', 'area' => 'kolkata', 'category' => 'apartment-flat', 'role' => 'owner', 'type' => 'pages', 'token' => 'x', 'id' => 1];
        $report = [];

        foreach (['guest' => null, 'user' => 'web', 'admin' => 'admin'] as $who => $guard) {
            $this->app['auth']->forgetGuards();
            $this->app['auth']->shouldUse('web');
            if ($guard === 'web') { $this->actingAs($user, 'web'); }
            if ($guard === 'admin') { $this->actingAs($admin, 'admin'); }
            $count = 0;

            foreach (Route::getRoutes() as $route) {
                if (! in_array('GET', $route->methods(), true)) { continue; }
                $uri = $route->uri();
                if ($who === 'admin' && ! str_starts_with($uri, 'admin')) { continue; }
                if (str_starts_with($uri, '_') || str_starts_with($uri, 'storage') || $uri === 'up' || str_contains($uri, 'sanctum')) { continue; }
                $skip = false;
                $uri = preg_replace_callback('/\{(\w+)\??\}/', function ($m) use ($subs, &$skip) { if (! isset($subs[$m[1]])) { $skip = true; return ''; } return $subs[$m[1]]; }, $uri);
                if ($skip || str_contains($uri, 'logout')) { continue; }
                $res = $this->get('/'.ltrim($uri, '/')); $count++;
                if ($res->getStatusCode() >= 500) {
                    $report[] = "$who /$uri => ".$res->getStatusCode().' '.substr((string) ($res->exception?->getMessage() ?? ''), 0, 160);
                }
            }
        }

        fwrite(STDERR, "routes hit per run: $count\n");
        $this->assertSame([], $report, implode("\n", $report));
    }
}

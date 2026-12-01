<?php

namespace Tests\Feature;

use App\Models\AirDeparture;
use App\Models\CompanyReview;
use App\Models\DestinationListing;
use App\Models\Organization;
use App\Models\RouteDeparture;
use App\Models\User;
use Database\Seeders\DemoCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DemoCatalogSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        putenv('NAVEGAYA_DEMO_DATA');
        putenv('DEMO_ACCOUNTS_PASSWORD');
        unset($_ENV['NAVEGAYA_DEMO_DATA'], $_ENV['DEMO_ACCOUNTS_PASSWORD'], $_SERVER['NAVEGAYA_DEMO_DATA'], $_SERVER['DEMO_ACCOUNTS_PASSWORD']);

        parent::tearDown();
    }

    private function allowDemo(string $password = 'clave-demo-123'): void
    {
        foreach (['NAVEGAYA_DEMO_DATA' => 'on', 'DEMO_ACCOUNTS_PASSWORD' => $password] as $key => $value) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }

    public function test_it_refuses_to_run_without_the_demo_switch(): void
    {
        $this->expectException(RuntimeException::class);

        $this->seed(DemoCatalogSeeder::class);
    }

    public function test_it_fills_the_public_site_and_can_run_twice(): void
    {
        $this->allowDemo();

        $this->seed(DemoCatalogSeeder::class);
        $this->seed(DemoCatalogSeeder::class);

        $this->assertSame(3, Organization::query()->where('type', 'transport_company')->where('ruc', 'like', '200000000%')->count());
        $this->assertTrue(RouteDeparture::query()->where('status', 'scheduled')->where('is_published', true)->where('departure_at', '>', now())->exists());
        $this->assertTrue(AirDeparture::query()->where('status', 'scheduled')->where('departure_at', '>', now())->exists());
        $this->assertSame(2, CompanyReview::query()->where('status', 'published')->count());
        $this->assertSame(6, DestinationListing::query()->publiclyVisible()->count());

        $admin = User::query()->where('email', 'admin@'.DemoCatalogSeeder::EMAIL_DOMAIN)->firstOrFail();
        $this->assertTrue(Hash::check('clave-demo-123', $admin->password));

        $this->get(route('companies.index'))->assertOk()->assertSee('Amazonas Demo Fluvial');
        $this->get(route('guide.index'))->assertOk()->assertSee('Hostal Demo Malecón');
        $this->actingAs($admin)->get(route('company.dashboard'))->assertOk();
        $this->actingAs(User::query()->where('email', 'viajero1@'.DemoCatalogSeeder::EMAIL_DOMAIN)->firstOrFail())
            ->get(route('travels.index'))->assertOk()->assertSee('DEMO-VJ-03');
    }
}

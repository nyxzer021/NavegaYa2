<?php

namespace Tests\Feature;

use App\Models\Advertisement;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class B2BAdvertisingTest extends TestCase
{
    use RefreshDatabase;

    public function test_business_can_submit_an_advertising_lead(): void
    {
        $this->get(route('advertising.create'))
            ->assertOk()
            ->assertSee('Haz visible tu negocio ante viajeros que exploran Loreto')
            ->assertSee('Atención comercial inmediata por WhatsApp');

        $this->post(route('advertising.store'), [
            'business_name' => 'Lodge Río Dorado',
            'business_type' => 'lodge_hotel',
            'contact_name' => 'Ana Pérez',
            'phone_whatsapp' => '+51 999 111 222',
            'email' => 'ventas@riodorado.test',
            'city_destination' => 'Iquitos',
            'ruc' => '20123456789',
            'placements' => ['home_hero', 'routes_sidebar'],
            'target_url' => 'https://example.test/lodge',
        ])->assertRedirect(route('advertising.create'));

        $this->assertSame(
            '¡Solicitud recibida con éxito! Nuestro equipo comercial se comunicará a tu WhatsApp en menos de 24 horas.',
            session('success_lead')
        );

        $this->assertDatabaseHas('advertisements', [
            'business_name' => 'Lodge Río Dorado',
            'status' => 'lead_pending',
            'monthly_fee' => 300,
        ]);
    }

    public function test_only_active_current_campaigns_are_selected_for_a_placement(): void
    {
        Advertisement::query()->delete();

        Advertisement::create([
            'business_name' => 'Tour Amazonas', 'business_type' => 'tour_operator', 'contact_name' => 'Ventas',
            'phone_whatsapp' => '999999999', 'city_destination' => 'Iquitos', 'placements' => ['home_carousel'],
            'category' => 'Tour', 'title' => 'Explora el Amazonas', 'status' => 'active',
            'starts_on' => today()->subDay(), 'ends_on' => today()->addDay(),
        ]);
        Advertisement::create([
            'business_name' => 'Campaña vencida', 'business_type' => 'restaurant', 'contact_name' => 'Ventas',
            'phone_whatsapp' => '988888888', 'city_destination' => 'Iquitos', 'placements' => ['home_carousel'],
            'category' => 'Restaurante', 'title' => 'Campaña vencida', 'status' => 'active',
            'ends_on' => today()->subDay(),
        ]);

        $this->assertSame(1, Advertisement::currentlyActive()->forPlacement('home_carousel')->count());

        $this->get(route('home'))->assertOk()->assertSee('Explora el Amazonas')->assertDontSee('Campaña vencida');
    }

    public function test_super_admin_can_approve_a_lead(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'Super Admin']));
        $ad = Advertisement::create([
            'business_name' => 'Restaurante Paiche', 'business_type' => 'restaurant', 'contact_name' => 'Gerencia',
            'phone_whatsapp' => '977777777', 'city_destination' => 'Iquitos', 'placements' => ['company_footer'],
            'category' => 'Restaurante', 'title' => 'Restaurante Paiche', 'status' => 'lead_pending',
        ]);

        $this->actingAs($admin)->patch(route('admin.ads.approve', $ad))->assertRedirect();
        $this->assertDatabaseHas('advertisements', ['id' => $ad->id, 'status' => 'active']);
    }

    public function test_super_admin_reviews_campaigns_and_cannot_create_or_edit_them(): void
    {
        Storage::fake('public');
        Advertisement::query()->delete();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'Super Admin']));

        $this->actingAs($admin)->get(route('admin.ads.index'))
            ->assertOk()
            ->assertSee('Carrusel y campañas')
            ->assertSee('Vista previa del carrusel principal')
            ->assertDontSee('Registrar campaña publicitaria');

        $this->actingAs($admin)->post(route('admin.ads.store'), [
            'business_name' => 'Lodge de prueba',
            'business_type' => 'lodge_hotel',
            'contact_name' => 'María Pérez',
            'phone_whatsapp' => '999999999',
            'city_destination' => 'Nauta',
            'placements' => ['home_hero'],
            'title' => 'Hospedaje frente al río',
            'description' => 'Campaña creada desde el panel administrativo.',
            'target_url' => 'https://example.test/lodge',
            'starts_on' => today()->toDateString(),
            'ends_on' => today()->addMonth()->toDateString(),
            'status' => 'active',
            'banner_image' => UploadedFile::fake()->image('lodge.webp', 1200, 700),
        ])->assertForbidden();
        $this->assertDatabaseMissing('advertisements', ['business_name' => 'Lodge de prueba']);
        $campaign = Advertisement::create(['business_name' => 'Otro negocio', 'category' => 'Hotel', 'title' => 'Visita Loreto', 'status' => 'lead_pending']);
        $this->patch(route('admin.advertisements.update', $campaign))->assertForbidden();
        $this->patch(route('admin.advertisements.reject', $campaign))->assertSessionHasErrors('reason');
        $this->patch(route('admin.advertisements.reject', $campaign), ['reason' => 'La portada está borrosa'])->assertSessionHasNoErrors();
        $this->get(route('admin.advertisements.index', ['status' => 'rejected']))->assertOk()->assertSee('La portada está borrosa');
        $this->get(route('admin.tours.index'))->assertRedirect(route('admin.tourism-partners.index'));

    }

    public function test_home_displays_the_carousel_without_the_deprecated_sidebar_ad(): void
    {
        Advertisement::query()->delete();
        $carousel = Advertisement::create([
            'business_name' => 'Hotel Carrusel', 'business_type' => 'lodge_hotel', 'contact_name' => 'Ventas',
            'phone_whatsapp' => '999999999', 'city_destination' => 'Iquitos',
            'placements' => ['home_carousel', 'home_sidebar'], 'category' => 'Hotel',
            'title' => 'Descansa junto al Amazonas', 'target_url' => 'https://example.test/hotel', 'status' => 'active',
        ]);
        $sidebar = Advertisement::create([
            'business_name' => 'Restaurante Lateral', 'business_type' => 'restaurant', 'contact_name' => 'Ventas',
            'phone_whatsapp' => '988888888', 'city_destination' => 'Iquitos',
            'placements' => ['home_sidebar'], 'category' => 'Restaurante',
            'title' => 'Sabores de Loreto', 'target_url' => 'https://example.test/restaurante', 'status' => 'active',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Descansa junto al Amazonas')
            ->assertDontSee('Sabores de Loreto');

        $this->assertSame(1, $carousel->fresh()->views);
        $this->assertSame(0, $sidebar->fresh()->views);
        $this->assertNull(session('home_sidebar_ad_id'));
    }

    public function test_home_carousel_prioritizes_campaigns_with_less_exposure(): void
    {
        Advertisement::query()->delete();

        foreach (range(0, 6) as $views) {
            Advertisement::create([
                'business_name' => "Empresa {$views}",
                'business_type' => 'lodge_hotel',
                'contact_name' => 'Ventas',
                'phone_whatsapp' => '999999999',
                'city_destination' => 'Iquitos',
                'placements' => ['home_carousel'],
                'category' => 'Hotel',
                'title' => "Portada empresa {$views}",
                'status' => 'active',
                'views' => $views,
            ]);
        }

        $response = $this->get(route('home'))->assertOk();

        foreach (range(0, 5) as $views) {
            $response->assertSee("Portada empresa {$views}");
        }

        $response->assertDontSee('Portada empresa 6');
    }

    public function test_home_prioritizes_contextual_campaign_for_searched_destination(): void
    {
        Advertisement::query()->delete();
        Advertisement::create(['business_name' => 'Hotel General', 'business_type' => 'lodge_hotel', 'category' => 'Hotel', 'contact_name' => 'Ventas', 'phone_whatsapp' => '999999999', 'city_destination' => 'Iquitos', 'placements' => ['search_results'], 'title' => 'Oferta general', 'status' => 'active', 'views' => 0]);
        Advertisement::create(['business_name' => 'Lodge Nauta', 'business_type' => 'lodge_hotel', 'category' => 'Hotel', 'contact_name' => 'Ventas', 'phone_whatsapp' => '988888888', 'city_destination' => 'Nauta', 'placements' => ['search_results'], 'title' => 'Descansa en Nauta', 'status' => 'active', 'views' => 20]);

        $this->get(route('home', ['origin' => 'Iquitos', 'destination' => 'Nauta']))
            ->assertOk()->assertSee('Descansa en Nauta')->assertSee('Recomendación para Nauta');
    }
}

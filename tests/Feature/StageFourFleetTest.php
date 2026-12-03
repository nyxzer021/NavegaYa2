<?php

namespace Tests\Feature;

use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\MasterRoute;
use App\Models\Organization;
use App\Models\Port;
use App\Models\Role;
use App\Models\RouteDeparture;
use App\Models\TransportRoute;
use App\Models\User;
use App\Models\Vessel;
use App\Models\VesselMaintenancePeriod;
use App\Models\VesselSeat;
use App\Support\FleetMaintenance;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StageFourFleetTest extends TestCase
{
    use RefreshDatabase;

    public function test_aircraft_plan_and_review_are_visible_to_the_correct_roles(): void
    {
        [$companyUser, $company] = $this->companyAdmin();
        $company->update(['modality' => 'aereo']);
        $aircraft = Aircraft::create(['organization_id' => $company->id, 'name' => 'Avión de prueba', 'registration_number' => 'OB-REV', 'seat_capacity' => 1, 'status' => 'pending_review', 'aircraft_kind' => 'light_aircraft']);
        $this->fillAircraft($aircraft);
        $this->actingAs($this->superAdmin())->get(route('admin.aircraft.seats', $aircraft))->assertOk()->assertViewIs('admin.fleet-compliance.plan');
        $this->post(route('admin.aircraft.seats.generate', $aircraft))->assertForbidden();
        $this->patch(route('admin.fleet-compliance.aircraft.verify', $aircraft), ['decision' => 'observe'])->assertSessionHasErrors('review_notes');
        $this->patch(route('admin.fleet-compliance.aircraft.verify', $aircraft), ['decision' => 'observe', 'review_notes' => 'Actualiza el seguro'])->assertSessionHasNoErrors();
        $this->get(route('admin.fleet-compliance.index', ['tab' => 'observed']))->assertSee('OB-REV')->assertSee('Actualiza el seguro');
        $this->get(route('admin.fleet-compliance.index'))->assertDontSee('OB-REV');
        $this->actingAs($companyUser)->patch(route('company.fleet.aircraft.update', $aircraft), [
            'name' => $aircraft->name, 'registration_number' => $aircraft->registration_number,
            'seat_capacity' => 1, 'aircraft_kind' => 'light_aircraft', 'life_vest_count' => 2,
            'dgac_expires_at' => '2028-05-01', 'aviation_policy' => 'SEG-123',
        ])->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $aircraft->fresh()->life_vest_count);
        $this->assertSame('2028-05-01', $aircraft->fresh()->dgac_expires_at->toDateString());
        $this->actingAs($companyUser)->get(route('company.fleet.index'))->assertOk()->assertSee('Actualiza el seguro');
    }

    /**
     * Fija el reloj al mediodía de Lima para que "hoy" sea la misma fecha en UTC y en Lima.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setTime(17, 0));
    }

    public function test_the_database_rejects_a_maintenance_period_that_ends_before_it_starts(): void
    {
        [, $company] = $this->companyAdmin();
        $vessel = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'Lancha Tope',
            'registration_number' => 'FLE-0',
            'vessel_type' => 'lancha',
            'seat_capacity' => 4,
            'status' => 'ready',
        ]);

        $this->expectException(QueryException::class);
        VesselMaintenancePeriod::create([
            'vessel_id' => $vessel->id,
            'starts_on' => '2026-11-10',
            'ends_on' => '2026-11-01',
            'kind' => 'maintenance',
        ]);
    }

    public function test_maintenance_cannot_end_before_it_starts_and_blocks_scheduled_departures(): void
    {
        [$admin, $company] = $this->companyAdmin();
        $vessel = Vessel::create(['organization_id' => $company->id, 'name' => 'Lancha Fecha', 'registration_number' => 'FLE-1', 'vessel_type' => 'lancha', 'seat_capacity' => 10, 'status' => 'ready']);
        $departure = $this->departure($company, $vessel, now()->addDays(3));

        $this->actingAs($admin)->post(route('company.fleet.vessels.maintenance.store', $vessel), [
            'starts_on' => now()->addDays(4)->toDateString(),
            'ends_on' => now()->addDays(2)->toDateString(),
            'kind' => 'maintenance',
        ])->assertSessionHasErrors('ends_on');
        $this->assertDatabaseCount('vessel_maintenance_periods', 0);

        $this->actingAs($admin)->post(route('company.fleet.vessels.maintenance.store', $vessel), [
            'starts_on' => now()->addDays(2)->toDateString(),
            'ends_on' => now()->addDays(4)->toDateString(),
            'kind' => 'repair',
        ])->assertSessionHasErrors('maintenance');
        $this->assertDatabaseCount('vessel_maintenance_periods', 0);
        $this->assertSame($departure->id, $departure->fresh()->id);

        $this->actingAs($admin)->post(route('company.fleet.vessels.maintenance.store', $vessel), [
            'starts_on' => now()->addDays(2)->toDateString(),
            'ends_on' => now()->addDays(4)->toDateString(),
            'kind' => 'repair',
            'resolutions' => [
                $departure->id => ['action' => 'reschedule', 'departure_at' => now()->addDays(8)->format('Y-m-d H:i'), 'reason' => 'Muelle en reparación'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('vessel_maintenance_periods', ['vessel_id' => $vessel->id, 'kind' => 'repair']);
        $this->assertTrue($departure->fresh()->departure_at->isSameDay(now()->addDays(8)));
        $this->assertSame('Muelle en reparación', $departure->fresh()->disruption_reason);
    }

    public function test_non_compliant_units_stay_visible_and_vests_are_checked_on_save(): void
    {
        [$admin, $company] = $this->companyAdmin();
        $vessel = Vessel::create(['organization_id' => $company->id, 'name' => 'Lancha Corta', 'registration_number' => 'FLE-2', 'vessel_type' => 'lancha', 'seat_capacity' => 1, 'status' => 'ready']);
        VesselSeat::create(['vessel_id' => $vessel->id, 'code' => '1A', 'deck' => 'principal', 'row_position' => 1, 'column_position' => 1]);
        VesselSeat::create(['vessel_id' => $vessel->id, 'code' => '1B', 'deck' => 'principal', 'row_position' => 1, 'column_position' => 2]);

        $this->actingAs($admin)->get(route('company.fleet.index'))
            ->assertOk()
            ->assertSee('Lancha Corta')
            ->assertSee('Esta unidad no cumple la capacidad o los chalecos');

        $this->actingAs($admin)->patch(route('company.fleet.vessels.update', $vessel), [
            'name' => 'Lancha Corta',
            'registration_number' => 'FLE-2',
            'vessel_type' => 'lancha',
            'seat_capacity' => 2,
            'life_vest_count' => 1,
        ])->assertSessionHasErrors('life_vest_count');
    }

    public function test_admin_capacity_counts_only_enabled_units_and_suspension_keeps_the_unit(): void
    {
        $reviewer = $this->superAdmin();
        $company = Organization::create(['type' => 'transport_company', 'legal_name' => 'Flota Admin', 'commercial_name' => 'Flota Admin', 'ruc' => '20641000001', 'email' => 'flota-admin@test.pe', 'status' => 'active']);
        $ready = Vessel::create(['organization_id' => $company->id, 'name' => 'Habilitada', 'registration_number' => 'FLE-3', 'vessel_type' => 'lancha', 'seat_capacity' => 10, 'life_vest_count' => 10, 'status' => 'ready']);
        $this->fillVessel($ready);
        Vessel::create(['organization_id' => $company->id, 'name' => 'Apagada', 'registration_number' => 'FLE-4', 'vessel_type' => 'lancha', 'seat_capacity' => 40, 'status' => 'inactive']);
        Vessel::create(['organization_id' => $company->id, 'name' => 'Sin plano', 'registration_number' => 'FLE-5', 'vessel_type' => 'lancha', 'seat_capacity' => 20, 'life_vest_count' => 20, 'status' => 'ready']);
        $aircraft = Aircraft::create(['organization_id' => $company->id, 'name' => 'Cessna', 'registration_number' => 'OB-FLE', 'aircraft_kind' => 'light_aircraft', 'seat_capacity' => 6, 'status' => 'ready']);
        $this->fillAircraft($aircraft);

        $this->actingAs($reviewer)->get(route('admin.fleet-compliance.index', ['tab' => 'approved']))
            ->assertOk()
            ->assertSee('Flota por validar')
            ->assertSee('Capacidad de las unidades habilitadas: 16 plazas')
            ->assertDontSee('Capacidad de las unidades habilitadas: 36 plazas');

        $this->actingAs($reviewer)->patch(route('admin.fleet-compliance.aircraft.suspend', $aircraft), [
            'reason' => 'Certificado de aeronavegabilidad vencido',
        ])->assertRedirect();

        $this->assertDatabaseHas('aircraft', ['id' => $aircraft->id, 'status' => 'suspended', 'suspended_by' => $reviewer->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'fleet_unit_suspended', 'subject_id' => $aircraft->id]);

        DB::table('users')->where('id', $reviewer->id)->delete();

        $this->assertNotNull(Aircraft::find($aircraft->id));
        $this->assertNull(Aircraft::find($aircraft->id)->suspended_by);
        $this->assertDatabaseHas('audit_logs', ['event' => 'fleet_unit_suspended', 'subject_id' => $aircraft->id, 'user_id' => null]);
    }

    public function test_legacy_maintenance_day_stays_visible_and_an_incomplete_plan_cannot_be_scheduled(): void
    {
        [$admin, $company] = $this->companyAdmin();
        $vessel = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'Lancha Día',
            'registration_number' => 'FLE-DIA',
            'vessel_type' => 'lancha',
            'seat_capacity' => 10,
            'status' => 'ready',
            'maintenance_scheduled_on' => '2026-12-01',
            'maintenance_kind' => 'reparacion',
            'life_vest_count' => 4,
            'dicapi_certificate_number' => 'DIC-1',
            'insurance_policy' => 'POL-1',
            'insurance_expires_at' => now()->addDays(10)->toDateString(),
            'inspection_expires_at' => now()->subDay()->toDateString(),
        ]);
        $later = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'Lancha Al Día',
            'registration_number' => 'FLE-OK',
            'vessel_type' => 'lancha',
            'seat_capacity' => 4,
            'life_vest_count' => 4,
            'status' => 'ready',
            'inspection_expires_at' => now()->addMonths(6)->toDateString(),
        ]);
        $departure = $this->departure($company, $vessel, now()->addDays(6));

        $this->actingAs($admin)->get(route('company.fleet.index'))
            ->assertOk()
            ->assertSee('Falta configurar el plano (0 de 10)')
            ->assertSee('01/12/2026')
            ->assertSee('un día')
            ->assertDontSee('disponible para programar salidas')
            ->assertDontSee('name="maintenance_scheduled_on"', false);

        $this->actingAs($admin)->patch(route('company.fleet.vessels.update', $vessel), [
            'name' => 'Lancha Día',
            'registration_number' => 'FLE-DIA',
            'vessel_type' => 'lancha',
            'seat_capacity' => 10,
        ])->assertRedirect();
        $this->assertSame('2026-12-01', $vessel->fresh()->maintenance_scheduled_on->toDateString());
        $vessel->update(['maintenance_scheduled_on' => now()->toDateString()]);
        $this->assertTrue(FleetMaintenance::blockedToday($vessel->fresh()));

        $this->actingAs($admin)->post(route('company.departures.store'), [
            'master_route_id' => $departure->transportRoute->master_route_id,
            'vessel_id' => $vessel->id,
            'departure_date' => now()->addDays(9)->toDateString(),
            'departure_time' => '08:00',
            'fare' => '40',
        ])->assertSessionHasErrors('vessel_id');
        $this->assertDatabaseCount('route_departures', 1);

        $reviewer = $this->superAdmin();
        $this->actingAs($reviewer)->get(route('admin.fleet-compliance.index', ['tab' => 'approved']))
            ->assertOk()
            ->assertSeeInOrder(['Lancha Día', 'Lancha Al Día'])
            ->assertSee('Vencido')
            ->assertSee('Faltan 6 chalecos')
            ->assertSee('4 chalecos · 10 plazas')
            ->assertSee('DIC-1')
            ->assertSee('POL-1')
            ->assertSee('Sin datos')
            ->assertDontSee('Sin número · Sin fecha')
            ->assertSee('Falta configurar el plano (0 de 10)')
            ->assertDontSee('disponible para programar salidas');
    }

    public function test_the_plan_box_counts_cabin_beds_as_people(): void
    {
        [$admin, $company] = $this->companyAdmin();
        $vessel = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'Lancha Camarote',
            'registration_number' => 'FLE-CAM',
            'vessel_type' => 'lancha',
            'seat_capacity' => 20,
            'life_vest_count' => 20,
            'status' => 'ready',
        ]);
        foreach (range(1, 16) as $number) {
            VesselSeat::create([
                'vessel_id' => $vessel->id,
                'code' => 'S'.$number,
                'deck' => 'principal',
                'row_position' => $number,
                'column_position' => 1,
            ]);
        }
        VesselSeat::create([
            'vessel_id' => $vessel->id,
            'code' => 'C-01',
            'deck' => 'principal',
            'space_type' => 'cabin_bed',
            'cabin_code' => 'C-01',
            'cabin_sold_as' => 'whole',
            'bed_count' => 4,
        ]);

        $this->actingAs($admin)->get(route('company.fleet.index'))
            ->assertOk()
            ->assertSeeInOrder(['Lancha Camarote', 'En el plano', '100%']);

        $this->actingAs($this->superAdmin())->get(route('admin.fleet-compliance.index', ['tab' => 'approved']))
            ->assertOk()
            ->assertSee('20/20')
            ->assertDontSee('17/20');
    }

    public function test_schedulable_capacity_skips_an_incomplete_plan_and_short_vests_sort_first(): void
    {
        [$admin, $company] = $this->companyAdmin();
        $complete = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'Lista',
            'registration_number' => 'FLE-LISTA',
            'vessel_type' => 'lancha',
            'seat_capacity' => 4,
            'life_vest_count' => 4,
            'status' => 'ready',
            'insurance_policy' => 'POL-OK',
            'insurance_expires_at' => now()->addYear()->toDateString(),
        ]);
        $this->fillVessel($complete);
        $short = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'Corta de chalecos',
            'registration_number' => 'FLE-CORTA',
            'vessel_type' => 'lancha',
            'seat_capacity' => 4,
            'life_vest_count' => 1,
            'status' => 'ready',
            'insurance_policy' => 'POL-CORTA',
            'insurance_expires_at' => now()->addYear()->toDateString(),
        ]);
        $this->fillVessel($short);
        $workshop = Vessel::create([
            'organization_id' => $company->id,
            'name' => 'En taller',
            'registration_number' => 'FLE-TALLER',
            'vessel_type' => 'lancha',
            'seat_capacity' => 4,
            'life_vest_count' => 4,
            'status' => 'ready',
            'maintenance_scheduled_on' => now()->toDateString(),
        ]);
        $this->fillVessel($workshop);

        $this->actingAs($admin)->get(route('company.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Asientos de la flota', '8', 'Las que se pueden programar']);

        $reviewer = $this->superAdmin();
        $this->actingAs($reviewer)->get(route('admin.fleet-compliance.index', ['tab' => 'approved']))
            ->assertOk()
            ->assertSee('Capacidad de las unidades habilitadas: 8 plazas')
            ->assertSee('Faltan 3 chalecos')
            ->assertSeeInOrder(['Corta de chalecos', 'Lista']);
    }

    /**
     * @return array{0: User, 1: Organization}
     */
    private function companyAdmin(): array
    {
        $organization = Organization::create([
            'type' => 'transport_company',
            'legal_name' => 'Flota Etapa',
            'commercial_name' => 'Flota Etapa',
            'ruc' => '20641000002',
            'email' => 'flota-etapa@test.pe',
            'status' => 'active',
            'modality' => 'fluvial',
        ]);
        $admin = User::factory()->create();
        $role = Role::firstOrCreate(['code' => 'company_admin'], ['name' => 'Administrador empresa']);
        $admin->roles()->attach($role, ['organization_id' => $organization->id]);
        $admin->organizations()->attach($organization->id, ['status' => 'active']);

        return [$admin, $organization];
    }

    private function superAdmin(): User
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'Superadmin']));

        return $admin;
    }

    private function fillVessel(Vessel $vessel): void
    {
        foreach (range(1, $vessel->seat_capacity) as $number) {
            VesselSeat::create([
                'vessel_id' => $vessel->id,
                'code' => 'S'.$number,
                'deck' => 'principal',
                'row_position' => $number,
                'column_position' => 1,
            ]);
        }
    }

    private function fillAircraft(Aircraft $aircraft): void
    {
        foreach (range(1, $aircraft->seat_capacity) as $number) {
            AircraftSeat::create([
                'aircraft_id' => $aircraft->id,
                'code' => 'A'.$number,
                'row_position' => $number,
                'column_position' => 1,
            ]);
        }
    }

    private function departure(Organization $organization, Vessel $vessel, $at): RouteDeparture
    {
        $origin = Port::create(['name' => 'Puerto A', 'city' => 'Iquitos', 'region' => 'Loreto', 'is_active' => true]);
        $destination = Port::create(['name' => 'Puerto B', 'city' => 'Nauta', 'region' => 'Loreto', 'is_active' => true]);
        $master = MasterRoute::create([
            'code' => 'TRM-FLE-'.$organization->id,
            'modality' => 'fluvial',
            'origin_city' => 'Iquitos',
            'destination_city' => 'Nauta',
            'origin_port_id' => $origin->id,
            'destination_port_id' => $destination->id,
            'status' => 'active',
        ]);
        $route = TransportRoute::create([
            'organization_id' => $organization->id,
            'master_route_id' => $master->id,
            'origin_port_id' => $origin->id,
            'destination_port_id' => $destination->id,
            'code' => 'FLE-RUTA',
        ]);

        return RouteDeparture::create([
            'transport_route_id' => $route->id,
            'vessel_id' => $vessel->id,
            'departure_at' => $at,
            'fare' => 80,
            'status' => 'scheduled',
        ]);
    }
}

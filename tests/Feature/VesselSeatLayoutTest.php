<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\Vessel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VesselSeatLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_generate_a_vessel_seat_layout(): void
    {
        $admin = User::factory()->create();
        $role = Role::create(['code' => 'company_admin', 'name' => 'Empresa']);
        $company = Organization::create(['type' => 'transport_company', 'legal_name' => 'Fluvial Test SAC', 'ruc' => '20123456789', 'email' => 'empresa@test.pe', 'status' => 'active']);
        $admin->roles()->attach($role, ['organization_id' => $company->id]);
        $admin->organizations()->attach($company->id, ['status' => 'active']);
        $vessel = Vessel::create(['organization_id' => $company->id, 'name' => 'Rio Test', 'registration_number' => 'PA-0001', 'vessel_type' => 'lancha', 'seat_capacity' => 24]);

        $this->actingAs($admin)->post(route('company.vessels.seats.generate', $vessel), [
            'rows' => 5, 'left_seats' => 2, 'right_seats' => 2, 'deck' => 'principal', 'seat_class' => 'standard',
        ])->assertRedirect(route('company.vessels.seats.edit', ['vessel' => $vessel, 'deck' => 'principal']));

        $this->assertDatabaseCount('vessel_seats', 20);
        $this->assertDatabaseHas('vessel_seats', ['vessel_id' => $vessel->id, 'code' => '1A']);
        $this->assertDatabaseHas('vessel_seats', ['vessel_id' => $vessel->id, 'code' => '5D']);
        $this->actingAs($admin)->post(route('company.vessels.seats.generate', $vessel), [
            'rows' => 2, 'left_seats' => 1, 'right_seats' => 1, 'deck' => 'superior', 'seat_class' => 'premium',
        ])->assertRedirect(route('company.vessels.seats.edit', ['vessel' => $vessel, 'deck' => 'superior']));
        $this->assertDatabaseCount('vessel_seats', 24);
        $this->assertDatabaseHas('vessel_seats', ['vessel_id' => $vessel->id, 'deck' => 'superior', 'code' => '1A']);
        $this->actingAs($admin)->get(route('company.vessels.seats.edit', ['vessel' => $vessel, 'deck' => 'principal']))
            ->assertOk()
            ->assertViewHas('otherDeckSeats', 4);

        $reviewer = User::factory()->create();
        $reviewer->roles()->attach(Role::create(['code' => 'super_admin', 'name' => 'Superadministrador']));
        $this->actingAs($reviewer)->get(route('admin.vessels.seats.edit', $vessel))
            ->assertOk()->assertSee('Cubierta principal')->assertSee('5D')->assertDontSee('Generar');
        $this->post(route('admin.vessels.seats.generate', $vessel))->assertForbidden();
        $this->put(route('admin.vessels.layout.save', $vessel))->assertForbidden();
        $this->post(route('admin.vessels.hammocks.store', $vessel))->assertForbidden();
        $this->post(route('admin.vessels.cabins.store', $vessel))->assertForbidden();
        $this->patch(route('admin.vessels.seats.toggle', [$vessel, $vessel->seats()->firstOrFail()]))->assertForbidden();
        $this->delete(route('admin.vessels.seats.destroy-deck', $vessel))->assertForbidden();
        $this->assertDatabaseCount('vessel_seats', 24);
    }

    public function test_layout_cannot_exceed_vessel_capacity(): void
    {
        $admin = User::factory()->create();
        $role = Role::create(['code' => 'company_admin', 'name' => 'Empresa']);
        $company = Organization::create(['type' => 'transport_company', 'legal_name' => 'Fluvial Test SAC', 'ruc' => '20123456789', 'email' => 'empresa@test.pe', 'status' => 'active']);
        $admin->roles()->attach($role, ['organization_id' => $company->id]);
        $admin->organizations()->attach($company->id, ['status' => 'active']);
        $vessel = Vessel::create(['organization_id' => $company->id, 'name' => 'Rio Test', 'registration_number' => 'PA-0001', 'vessel_type' => 'lancha', 'seat_capacity' => 10]);

        $this->actingAs($admin)->from(route('company.vessels.seats.edit', $vessel))->post(route('company.vessels.seats.generate', $vessel), [
            'rows' => 3, 'left_seats' => 2, 'right_seats' => 2, 'deck' => 'principal', 'seat_class' => 'standard',
        ])->assertRedirect(route('company.vessels.seats.edit', $vessel))->assertSessionHasErrors('rows');

        $this->assertDatabaseCount('vessel_seats', 0);
    }
}

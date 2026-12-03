<?php

namespace Tests\Feature;

use App\Models\CompanyReview;
use App\Models\ContentReport;
use App\Models\Organization;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSanction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentModerationTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_report_a_published_company_review(): void
    {
        $organization = Organization::create(['type' => 'transport_company', 'legal_name' => 'Selva SAC', 'ruc' => '20123456789', 'email' => 'selva@test.pe', 'status' => 'active']);
        $author = User::factory()->create();
        $reporter = User::factory()->create();
        $review = CompanyReview::create(['organization_id' => $organization->id, 'user_id' => $author->id, 'rating' => 2, 'comment' => 'Comentario público para la empresa.', 'status' => 'published']);

        $this->actingAs($reporter)->post(route('companies.reviews.report', [$organization, $review]), ['reason' => 'harassment', 'details' => 'Contiene un ataque personal.'])->assertRedirect();

        $this->assertDatabaseHas('content_reports', ['content_type' => 'company_review', 'content_id' => $review->id, 'priority' => 'high', 'status' => 'open']);
    }

    public function test_super_admin_can_hide_reported_content_with_a_recorded_reason(): void
    {
        $organization = Organization::create(['type' => 'transport_company', 'legal_name' => 'Selva SAC', 'ruc' => '20123456789', 'email' => 'selva@test.pe', 'status' => 'active']);
        $author = User::factory()->create();
        $review = CompanyReview::create(['organization_id' => $organization->id, 'user_id' => $author->id, 'rating' => 1, 'comment' => 'Comentario que será moderado.', 'status' => 'published']);
        $report = ContentReport::create(['reporter_id' => $author->id, 'content_type' => 'company_review', 'content_id' => $review->id, 'reason' => 'harassment', 'priority' => 'high']);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'Super Admin']));

        $this->actingAs($admin)->patch(route('admin.moderation.resolve', $report), ['resolution' => 'hide', 'moderator_notes' => 'Se oculta por incumplir las normas de convivencia.'])->assertRedirect();

        $this->assertSame('rejected', $review->fresh()->status);
        $this->assertDatabaseHas('content_reports', ['id' => $report->id, 'status' => 'resolved', 'resolution' => 'hide', 'reviewed_by' => $admin->id]);
        $this->get(route('admin.moderation.index', ['type' => 'reporte', 'status' => 'hidden']))->assertOk()->assertSee($review->comment);
    }

    public function test_block_from_a_card_hides_other_posts_ends_sessions_and_can_be_revoked(): void
    {
        $company = Organization::create(['type' => 'transport_company', 'legal_name' => 'Empresa fluvial', 'ruc' => '20123456789', 'email' => 'barco@example.test', 'status' => 'active']);
        $author = User::factory()->create();
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::firstOrCreate(['code' => 'super_admin'], ['name' => 'Administrador']));
        $review = CompanyReview::create(['organization_id' => $company->id, 'user_id' => $author->id, 'comment' => 'P.a.L.á.B.r.a', 'rating' => 3, 'status' => 'pending']);
        $older = CompanyReview::create(['organization_id' => $company->id, 'user_id' => $author->id, 'comment' => 'Anterior', 'rating' => 4, 'status' => 'published']);
        $this->actingAs($admin)->put(route('admin.moderation.words'), ['words' => 'palabra'])->assertRedirect();
        $this->get(route('admin.moderation.index'))->assertOk()->assertSee('Posible contenido ofensivo');
        $url = route('admin.moderation.decide', ['empresa', $review->id]);
        $this->patch($url, ['action' => 'block', 'reason' => 'otro', 'duration' => '7'])->assertSessionHasErrors('note');
        $this->patch($url, ['action' => 'block', 'reason' => 'acoso', 'duration' => '7'])->assertSessionHasNoErrors();
        $this->assertSame('rejected', $older->fresh()->status);
        $block = UserSanction::activeBlock($author);
        $this->assertSame($review->id, (int) $block->content_id);
        $this->actingAs($author)->get(route('home'))->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->actingAs($admin)->patch(route('admin.moderation.revoke', $block))->assertRedirect();
        $this->assertNull(UserSanction::activeBlock($author));
        $author->roles()->attach($admin->roles()->first());
        $this->patch($url, ['action' => 'block', 'reason' => 'acoso', 'duration' => 'permanent'])->assertForbidden();
        $review->update(['user_id' => $admin->id]);
        $this->patch($url, ['action' => 'block', 'reason' => 'acoso', 'duration' => '30'])->assertForbidden();
    }
}

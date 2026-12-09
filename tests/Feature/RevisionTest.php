<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Revision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevisionTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_update_revision_status_and_response_note(): void
    {
        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);
        $revision = Revision::factory()->create(['project_id' => $project->id]);

        $this->actingAs($staff)
            ->patch(route('revisions.update', $revision), [
                'status' => Revision::STATUS_SELESAI,
                'response_note' => 'Sudah diterapkan pada halaman katalog.',
            ])
            ->assertRedirect();

        $revision->refresh();

        $this->assertSame(Revision::STATUS_SELESAI, $revision->status);
        $this->assertSame('Sudah diterapkan pada halaman katalog.', $revision->response_note);
        $this->assertSame($staff->id, $revision->responded_by);
        $this->assertNotNull($revision->responded_at);
    }

    public function test_revision_status_must_be_valid(): void
    {
        $staff = User::factory()->create();
        $revision = Revision::factory()->create();

        $this->actingAs($staff)
            ->patch(route('revisions.update', $revision), [
                'status' => 'status-tidak-ada',
            ])
            ->assertSessionHasErrors('status');
    }

    public function test_guest_cannot_update_revision(): void
    {
        $revision = Revision::factory()->create();

        $this->patch(route('revisions.update', $revision), [
            'status' => Revision::STATUS_SELESAI,
        ])->assertRedirect(route('login'));
    }
}

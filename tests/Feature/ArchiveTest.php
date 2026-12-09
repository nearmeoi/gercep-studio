<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ArchiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_archive_requires_authentication(): void
    {
        $this->get(route('archive.index'))->assertRedirect(route('login'));
    }

    public function test_archive_lists_and_filters_project_documents(): void
    {
        $staff = User::factory()->create();
        $first = Project::factory()->create(['name' => 'Proyek Alpha']);
        $second = Project::factory()->create(['name' => 'Proyek Beta']);
        $first->members()->attach($staff);
        $second->members()->attach($staff);

        ProjectDocument::create([
            'project_id' => $first->id,
            'category' => 'spesifikasi',
            'title' => 'Spesifikasi Alpha',
            'path' => 'project-documents/'.$first->id.'/spesifikasi.pdf',
            'original_name' => 'spesifikasi-alpha.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $staff->id,
        ]);

        ProjectDocument::create([
            'project_id' => $second->id,
            'category' => 'invoice',
            'title' => 'Invoice Beta',
            'path' => 'project-documents/'.$second->id.'/invoice.pdf',
            'original_name' => 'invoice-beta.pdf',
            'mime_type' => 'application/pdf',
            'size' => 1024,
            'uploaded_by' => $staff->id,
        ]);

        $this->actingAs($staff)
            ->get(route('archive.index'))
            ->assertOk()
            ->assertSee('Arsip dokumen')
            ->assertSee('Spesifikasi Alpha')
            ->assertSee('Invoice Beta')
            ->assertSee('Perjanjian Kerja Proyek (Tim)');

        $this->actingAs($staff)
            ->get(route('archive.index', ['project_id' => $first->id, 'category' => 'spesifikasi']))
            ->assertOk()
            ->assertSee('Spesifikasi Alpha')
            ->assertDontSee('Invoice Beta');

        $this->actingAs($staff)
            ->get(route('archive.index', ['q' => 'Invoice Beta']))
            ->assertOk()
            ->assertSee('Invoice Beta')
            ->assertDontSee('Spesifikasi Alpha');
    }

    public function test_staff_can_upload_a_team_contract_from_the_archive(): void
    {
        Storage::fake('local');

        $staff = User::factory()->create();
        $project = Project::factory()->create();
        $project->members()->attach($staff);

        $this->actingAs($staff)
            ->post(route('archive.store'), [
                'project_id' => $project->id,
                'category' => 'perjanjian_kerja_tim',
                'title' => 'Perjanjian kerja tim desain',
                'file' => UploadedFile::fake()->create('perjanjian-tim.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('archive.index', ['project_id' => $project->id]))
            ->assertSessionHas('success');

        $document = ProjectDocument::query()->firstOrFail();

        $this->assertSame($project->id, $document->project_id);
        $this->assertSame('perjanjian_kerja_tim', $document->category);
        $this->assertSame('Perjanjian Kerja Proyek (Tim)', $document->category_label);
        $this->assertSame($staff->id, $document->uploaded_by);
        Storage::disk('local')->assertExists($document->path);
    }

    public function test_archive_upload_requires_a_project_and_a_known_category(): void
    {
        Storage::fake('local');

        $staff = User::factory()->create();

        $this->actingAs($staff)
            ->post(route('archive.store'), [
                'category' => 'kategori-tidak-ada',
                'title' => '',
            ])
            ->assertSessionHasErrors(['project_id', 'category', 'title', 'file']);

        $this->assertDatabaseCount('project_documents', 0);
    }
}

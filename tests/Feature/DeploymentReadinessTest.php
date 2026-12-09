<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\PrivateStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeploymentReadinessTest extends TestCase
{
    use RefreshDatabase;

    public function test_private_storage_can_be_pointed_at_an_object_store_disk(): void
    {
        Storage::fake('r2');
        config(['filesystems.private_disk' => 'r2']);

        PrivateStorage::disk()->put('commission-proofs/contoh.pdf', 'isi');

        Storage::disk('r2')->assertExists('commission-proofs/contoh.pdf');
        $this->assertSame('r2', PrivateStorage::diskName());
    }

    public function test_create_director_command_bootstraps_the_first_admin(): void
    {
        $this->artisan('gercep:create-director', [
            '--if-empty' => true,
            '--code' => 'DIR-001',
            '--name' => 'Direktur Utama',
            '--email' => 'direktur@example.com',
            '--password' => 'password-kuat',
        ])->assertSuccessful();

        $user = User::query()->firstOrFail();

        $this->assertSame('DIR-001', $user->employee_code);
        $this->assertSame('direktur@example.com', $user->email);
        $this->assertSame(User::ROLE_DIRECTOR, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('password-kuat', $user->password));
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_create_director_command_is_idempotent_with_the_if_empty_flag(): void
    {
        User::factory()->create();

        $this->artisan('gercep:create-director', [
            '--if-empty' => true,
            '--code' => 'DIR-001',
            '--name' => 'Direktur Kedua',
            '--email' => 'direktur2@example.com',
            '--password' => 'password-kuat',
        ])
            ->expectsOutput('Database sudah memiliki user; pembuatan akun dilewati.')
            ->assertSuccessful();

        $this->assertSame(1, User::query()->count());
    }
}

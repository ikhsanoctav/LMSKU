<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\LecturerModuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserControllerStoreTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(LecturerModuleSeeder::class);
        $this->admin = User::where('email', 'admin@ukri.ac.id')->first();
    }

    public function test_can_create_mahasiswa(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Budi Mahasiswa',
            'email' => 'budi.mhs@ukri.ac.id',
            'role' => 'mahasiswa',
            'npm' => '2210631170999',
            'faculty' => 'Fakultas Sains dan Terapan (FAST)',
            'department' => 'Teknik Informatika (S1)',
            'password' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'budi.mhs@ukri.ac.id']);
    }

    public function test_can_create_dosen(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Dosen Pengampu Baru',
            'email' => 'dosen.baru@ukri.ac.id',
            'role' => 'dosen',
            'nidn' => '0499887766',
            'nip' => '199001012020121099',
            'faculty' => 'Fakultas Sains dan Terapan (FAST)',
            'department' => 'Teknik Informatika (S1)',
            'password' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'dosen.baru@ukri.ac.id']);
    }

    public function test_create_dosen_without_nip_and_nidn(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Dosen Tanpa NIP',
            'email' => 'dosen.tanpanip@ukri.ac.id',
            'role' => 'dosen',
            'faculty' => 'Fakultas Sains dan Terapan (FAST)',
            'department' => 'Teknik Informatika (S1)',
            'password' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'dosen.tanpanip@ukri.ac.id']);
    }

    public function test_can_create_tu(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Staf TU 2',
            'email' => 'tu2@ukri.ac.id',
            'role' => 'tu',
            'nip' => '199201012020121088',
            'faculty' => 'Fakultas Sains dan Terapan (FAST)',
            'department' => 'Tata Usaha & Pelayanan Perkuliahan',
            'password' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'tu2@ukri.ac.id']);
    }

    public function test_cannot_create_with_duplicate_npm(): void
    {
        $existing = User::where('role', 'mahasiswa')->whereNotNull('npm')->first();

        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Duplikat NPM',
            'email' => 'duplikat@ukri.ac.id',
            'role' => 'mahasiswa',
            'npm' => $existing->npm,
            'password' => 'password123',
        ]);

        // If validation doesn't catch it, this will fail or throw 500
        $response->assertSessionHasErrors(['npm']);
    }

    public function test_can_create_with_role_admin(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/users', [
            'name' => 'Admin Baru',
            'email' => 'admin.baru@ukri.ac.id',
            'role' => 'admin',
            'password' => 'password123',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'admin.baru@ukri.ac.id']);
    }
}

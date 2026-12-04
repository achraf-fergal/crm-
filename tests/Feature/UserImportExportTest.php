<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserImportExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'Test Admin']);
        Permission::firstOrCreate(['name' => 'users.view']);
        Permission::firstOrCreate(['name' => 'users.create']);
        $role->givePermissionTo(['users.view', 'users.create']);

        $this->admin = User::factory()->create(['status' => true]);
        $this->admin->assignRole('Test Admin');
    }

    public function test_admin_can_export_users_csv(): void
    {
        User::factory()->create(['name' => 'Alice Test', 'email' => 'alice@example.com']);

        $response = $this->actingAs($this->admin)
            ->get(route('users.export', 'csv'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $file = $response->baseResponse->getFile();
        $content = file_get_contents($file->getPathname());
        $this->assertStringContainsString('Alice Test', $content);
    }

    public function test_admin_can_export_users_excel(): void
    {
        User::factory()->create(['name' => 'Bob Test', 'email' => 'bob@example.com']);

        $response = $this->actingAs($this->admin)
            ->get(route('users.export', 'xlsx'));

        $response->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    }

    public function test_admin_can_download_import_template(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('users.import.template'));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $file = $response->baseResponse->getFile();
        $content = file_get_contents($file->getPathname());
        $this->assertStringContainsString('Nom', $content);
    }

    public function test_admin_can_import_users_from_csv(): void
    {
        Role::firstOrCreate(['name' => 'Commercial Test']);

        $csv = "Nom;Email;Téléphone;Adresse;Genre;Statut;Rôle;Mot de passe\n";
        $csv .= "Jean Dupont;jean@import.test;0600000000;Casablanca;Homme;Actif;Commercial Test;Password123!\n";

        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $response = $this->actingAs($this->admin)
            ->post(route('users.import'), ['file' => $file]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('users', ['email' => 'jean@import.test']);
    }

    public function test_import_reports_validation_errors(): void
    {
        $csv = "Nom;Email;Téléphone;Adresse;Genre;Statut;Rôle;Mot de passe\n";
        $csv .= ";bad-email;0600000000;;;;Commercial;Password123!\n";

        $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

        $response = $this->actingAs($this->admin)
            ->post(route('users.import'), ['file' => $file]);

        $response->assertRedirect()
            ->assertSessionHas('success')
            ->assertSessionHas('import_errors');
    }
}

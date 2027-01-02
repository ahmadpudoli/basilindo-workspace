<?php

use App\Modules\ProjectManagement\Application\ProjectIntegrationService;
use App\Modules\ProjectManagement\Domain\Models\Project;
use App\Modules\Integration\Application\Services\OdooPostgresDataSource;
use App\Modules\Integration\Application\Services\OdooReferenceSyncService;
use Core\Models\Company;
use Core\Models\User;
use Illuminate\Support\Facades\DB;

it('backfills project, parties, and members to pm tables while preserving IDs and the legacy rows', function (): void {
    $company = Company::query()->create([
        'name' => 'Ownership migration test '.uniqid(),
        'code' => 'OWN-'.strtoupper(substr(uniqid(), -8)),
        'status' => 'active',
    ]);
    $user = User::factory()->create();
    $projectId = (int) DB::connection('core')->table('projects')->insertGetId([
        'company_id' => $company->getKey(),
        'project_number' => 'PRJ-OWN-'.strtoupper(substr(uniqid(), -6)),
        'name' => 'Legacy source project',
        'source_system' => null,
        'is_integrated' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $partyId = (int) DB::connection('core')->table('project_parties')->insertGetId([
        'project_id' => $projectId,
        'company_id' => $company->getKey(),
        'role' => 'client',
        'is_primary' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $memberId = (int) DB::connection('core')->table('project_members')->insertGetId([
        'project_id' => $projectId,
        'user_id' => $user->getKey(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $migration = require dirname(base_path()).'/core/database/migrations/file-organizer/2026_12_31_000001_migrate_project_ownership_to_pm.php';
    $migration->up();

    expect(DB::connection('pm')->table('projects')->where('id', $projectId)->value('project_number'))
        ->toBe(DB::connection('core')->table('projects')->where('id', $projectId)->value('project_number'))
        ->and(DB::connection('pm')->table('project_parties')->where('id', $partyId)->exists())->toBeTrue()
        ->and(DB::connection('pm')->table('project_members')->where('id', $memberId)->exists())->toBeTrue()
        ->and(DB::connection('core')->table('projects')->where('id', $projectId)->exists())->toBeTrue();
});

it('uses the pm pivot tables for project members and client parties', function (): void {
    $client = Company::query()->create([
        'name' => 'PM relation test '.uniqid(),
        'code' => 'PMR-'.strtoupper(substr(uniqid(), -8)),
        'status' => 'active',
    ]);
    $user = User::factory()->create();
    $project = Project::query()->create(['company_id' => $client->getKey(), 'name' => 'PM relation project']);
    $project->members()->attach($user->getKey());
    $project->parties()->create(['company_id' => $client->getKey(), 'role' => 'client', 'is_primary' => true]);

    expect($project->members()->whereKey($user->getKey())->exists())->toBeTrue()
        ->and($project->clients()->whereKey($client->getKey())->exists())->toBeTrue()
        ->and(DB::connection('pm')->table('project_members')->where('project_id', $project->getKey())->exists())->toBeTrue()
        ->and(DB::connection('pm')->table('project_parties')->where('project_id', $project->getKey())->exists())->toBeTrue();
});

it('upserts Odoo projects idempotently through the Project Management application service', function (): void {
    $company = Company::query()->create([
        'name' => 'Odoo integration test '.uniqid(),
        'code' => 'ODO-'.strtoupper(substr(uniqid(), -8)),
        'status' => 'active',
    ]);
    $service = app(ProjectIntegrationService::class);
    $attributes = [
        'company_id' => $company->getKey(),
        'name' => 'Odoo project original',
        'source_system' => 'odoo',
        'source_database' => 'test_odoo',
        'external_id' => 'odoo-'.uniqid(),
    ];

    $created = $service->upsertExternalProject($attributes);
    $updated = $service->upsertExternalProject([...$attributes, 'name' => 'Odoo project updated']);

    expect($updated->getKey())->toBe($created->getKey())
        ->and($updated->fresh()->name)->toBe('Odoo project updated')
        ->and(DB::connection('pm')->table('projects')->where('external_id', $attributes['external_id'])->count())->toBe(1);
});

it('keeps the Odoo project normalization flow writing to pm and preserving its local reference', function (): void {
    $company = Company::query()->create([
        'name' => 'Odoo adapter test '.uniqid(),
        'code' => 'ODA-'.strtoupper(substr(uniqid(), -8)),
        'status' => 'active',
    ]);
    DB::connection('core')->table('external_references')->insert([
        'source_system' => 'odoo',
        'source_database' => 'test_odoo_adapter',
        'entity_type' => 'res_company',
        'external_id' => '42',
        'local_entity_type' => 'company',
        'local_id' => (string) $company->getKey(),
        'sync_status' => 'mapped',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $source = Mockery::mock(OdooPostgresDataSource::class);
    $source->shouldReceive('sourceDatabase')->andReturn('test_odoo_adapter');
    $source->shouldReceive('changedCompanies')->andReturn([]);
    $source->shouldReceive('changedPartners')->andReturn([]);
    $source->shouldReceive('changedOpportunities')->andReturn([]);
    $source->shouldReceive('changedProjects')->andReturn([(object) [
        'id' => 90210,
        'name' => 'Odoo supplied project',
        'company_id' => 42,
        'opportunity_id' => null,
        'write_date' => '2026-12-31 09:00:00',
    ]]);

    $run = app()->make(OdooReferenceSyncService::class, ['source' => $source])->run();
    $projectReference = DB::connection('core')->table('external_references')->where([
        'source_system' => 'odoo',
        'source_database' => 'test_odoo_adapter',
        'entity_type' => 'project_project',
        'external_id' => '90210',
    ])->first();

    expect($run->status)->toBe('completed')
        ->and($projectReference?->local_entity_type)->toBe('project')
        ->and(DB::connection('pm')->table('projects')->where('id', $projectReference?->local_id)->value('name'))->toBe('Odoo supplied project')
        ->and(DB::connection('core')->table('projects')->where('name', 'Odoo supplied project')->exists())->toBeFalse();
});

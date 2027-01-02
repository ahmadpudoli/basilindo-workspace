<?php

use App\Modules\ProjectManagement\Domain\Models\Project;
use App\Modules\ProjectManagement\Domain\Models\ProjectNote;
use App\Modules\ProjectManagement\Domain\Models\Ticket;
use App\Modules\ProjectManagement\Domain\Models\TicketPriority;
use App\Modules\ProjectManagement\Domain\Models\TicketStatus;
use App\Modules\DocumentManagement\Domain\Models\Document;
use App\Modules\DocumentManagement\Domain\Models\DocumentType;
use Core\Models\Company;
use Core\Models\Permission;
use Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function pmVisibilityCompany(string $name): Company
{
    return Company::create([
        'name' => $name,
        'code' => Str::upper(Str::substr(Str::replace(' ', '-', $name), 0, 12)).'-'.Str::random(6),
    ]);
}

it('keeps dashboard board timeline and ticket export within the member project scope', function () {
    $member = User::factory()->create();
    $member->givePermissionTo(
        Permission::findOrCreate('access_project_management', 'web'),
        Permission::findOrCreate('view_project', 'web'),
        Permission::findOrCreate('view_ticket', 'web'),
    );
    $company = pmVisibilityCompany('PM visibility '.Str::random(5));
    $visibleProject = Project::create(['company_id' => $company->id, 'name' => 'Visible scope project']);
    $hiddenProject = Project::create(['company_id' => $company->id, 'name' => 'Hidden scope project']);
    $visibleProject->members()->attach($member);
    $visibleTicket = Ticket::create(['project_id' => $visibleProject->id, 'name' => 'Visible scope task', 'due_date' => now()->addDay()]);
    $hiddenTicket = Ticket::create(['project_id' => $hiddenProject->id, 'name' => 'Hidden scope task', 'due_date' => now()->addDay()]);

    $this->actingAs($member)->get(route('workspace.project-management'))
        ->assertOk()->assertSee($visibleTicket->name)->assertDontSee($hiddenTicket->name);
    $this->get(route('workspace.pm.board'))
        ->assertOk()->assertSee($visibleTicket->name)->assertDontSee($hiddenTicket->name);
    $this->get(route('workspace.pm.timeline'))
        ->assertOk()->assertSee($visibleTicket->name)->assertDontSee($hiddenTicket->name);

    $export = $this->get(route('workspace.pm.tickets.export'))->assertOk()->streamedContent();
    expect($export)->toContain($visibleTicket->name)->not->toContain($hiddenTicket->name);
});

it('denies note and status writes without their granular permissions', function () {
    $member = User::factory()->create();
    $company = pmVisibilityCompany('PM write permission '.Str::random(5));
    $project = Project::create(['company_id' => $company->id, 'name' => 'Permission project']);
    $project->members()->attach($member);
    $note = ProjectNote::create([
        'project_id' => $project->id,
        'created_by' => $member->id,
        'title' => 'Existing note',
        'content' => 'Existing content',
        'note_date' => now()->toDateString(),
    ]);

    $this->actingAs($member)
        ->put(route('workspace.pm.update', ['notes', $note->id]), [
            'project_id' => $project->id,
            'title' => 'Changed note',
            'content' => 'Changed content',
            'note_date' => now()->toDateString(),
        ])
        ->assertForbidden();

    $this->post(route('workspace.pm.store', 'statuses'), [
        'name' => 'Unauthorized status',
        'color' => '#123456',
        'sort_order' => 1,
        'is_completed' => false,
    ])->assertForbidden();

    expect($note->fresh()->title)->toBe('Existing note');
});

it('rejects updating a document to a project owned by another company', function () {
    $member = User::factory()->create();
    $company = Company::create([
        'name' => 'Document company '.Str::random(5),
        'code' => 'DOC-'.Str::random(8),
        'entity_type' => 'company',
        'classification' => 'internal',
        'status' => 'active',
        'roles' => ['operating_company'],
    ]);
    $otherCompany = Company::create([
        'name' => 'Other document company '.Str::random(5),
        'code' => 'DOC-'.Str::random(8),
        'entity_type' => 'company',
        'classification' => 'internal',
        'status' => 'active',
        'roles' => ['operating_company'],
    ]);
    $member->companies()->attach([$company->id, $otherCompany->id]);
    $member->givePermissionTo(
        Permission::findOrCreate('view_document', 'web'),
        Permission::findOrCreate('update_document', 'web'),
    );
    $project = Project::create(['company_id' => $company->id, 'name' => 'Company project']);
    $otherProject = Project::create(['company_id' => $otherCompany->id, 'name' => 'Other company project']);
    $type = DocumentType::create(['name' => 'General document', 'code' => 'general-'.Str::random(5)]);
    $document = Document::create([
        'company_id' => $company->id,
        'project_id' => $project->id,
        'document_type_id' => $type->id,
        'uploaded_by' => $member->id,
        'title' => 'Company scoped document',
        'original_filename' => 'company-scoped.pdf',
        'document_date' => now()->toDateString(),
    ]);

    $this->actingAs($member)
        ->put(route('workspace.documents.update', $document), [
            'company_id' => $company->id,
            'project_id' => $otherProject->id,
            'document_type_id' => $type->id,
            'title' => $document->title,
            'document_date' => now()->toDateString(),
        ])
        ->assertSessionHasErrors('project_id');

    expect($document->fresh()->project_id)->toBe($project->id);
});

it('accepts task status and priority IDs stored on the pm connection', function () {
    $member = User::factory()->create();
    $member->givePermissionTo(Permission::findOrCreate('create_ticket', 'web'));
    $company = Company::create([
        'name' => 'Operational PM company '.Str::random(5),
        'code' => 'OPM-'.Str::random(8),
        'entity_type' => 'company',
        'classification' => 'internal',
        'status' => 'active',
        'roles' => ['operating_company'],
    ]);
    $member->companies()->attach($company);
    $project = Project::create(['company_id' => $company->id, 'name' => 'Task validation project']);
    $status = TicketStatus::create(['project_id' => $project->id, 'name' => 'PM validated status']);
    $priority = TicketPriority::create(['name' => 'PM validated priority']);

    $this->actingAs($member)
        ->post(route('workspace.pm.store', 'tickets'), [
            'project_id' => $project->id,
            'ticket_status_id' => $status->id,
            'priority_id' => $priority->id,
            'name' => 'Task with PM status and priority',
        ])
        ->assertRedirect(route('workspace.pm.resource', 'tickets'));

    expect(Ticket::query()->where('name', 'Task with PM status and priority')->exists())->toBeTrue();
});

it('shows note and comment navigation for their matching view permissions', function () {
    $member = User::factory()->create();
    $member->givePermissionTo(
        Permission::findOrCreate('access_project_management', 'web'),
        Permission::findOrCreate('view_any_note', 'web'),
        Permission::findOrCreate('view_any_comment', 'web'),
    );

    $this->actingAs($member)
        ->get(route('workspace.pm.resource', 'notes'))
        ->assertOk()
        ->assertSee(route('workspace.pm.resource', 'notes'), false)
        ->assertSee(route('workspace.pm.resource', 'comments'), false);
});

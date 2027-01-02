<?php

namespace App\Modules\ProjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\ProjectManagement\Domain\Models\Ticket;
use App\Modules\ProjectManagement\Application\ProjectManagementVisibility;
use Core\Models\Company;
use App\Modules\ProjectManagement\Domain\Models\Project;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Support\Facades\Gate;

class TicketDataController extends Controller
{
    public function export(Request $request, AuditLogger $audit, ProjectManagementVisibility $visibility): StreamedResponse
    {
        Gate::authorize('viewAny', Ticket::class);
        $tickets = $visibility->tickets($request->user())->with(['project', 'status', 'priority', 'assignees'])->latest()->get();
        $audit->record('project_management.tickets.exported', null, metadata: ['record_count' => $tickets->count()]);

        return response()->streamDownload(function () use ($tickets): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['project_id', 'project', 'ticket_id', 'name', 'description', 'status', 'priority', 'assignees', 'start_date', 'due_date']);
            foreach ($tickets as $ticket) {
                fputcsv($output, [$ticket->project_id, $ticket->project?->name, $ticket->uuid, $ticket->name, $ticket->description, $ticket->status?->name, $ticket->priority?->name, $ticket->assignees->pluck('email')->implode('|'), $ticket->start_date?->toDateString(), $ticket->due_date?->toDateString()]);
            }
            fclose($output);
        }, 'tugas-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function import(Request $request): RedirectResponse
    {
        Gate::authorize('create', Ticket::class);
        $data = $request->validate(['ticket_file' => 'required|file|mimes:csv,txt|max:5120']);
        $handle = fopen($data['ticket_file']->getRealPath(), 'rb');
        $headers = fgetcsv($handle);
        abort_unless($headers && in_array('project_id', $headers, true) && in_array('name', $headers, true), 422, 'CSV harus memiliki kolom project_id dan name.');
        $activeCompanyIds = Company::query()->operationalFor($request->user())->pluck('companies.id');
        $rows = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => $value !== null && $value !== '')) === 0) { continue; }
            $record = array_combine($headers, array_pad($row, count($headers), null));
            $project = Project::query()->findOrFail($record['project_id']);
            Gate::authorize('view', $project);
            abort_unless($activeCompanyIds->contains($project->company_id), 422, 'Project untuk tugas baru harus berada pada perusahaan yang aktif.');
            validator($record, ['project_id' => 'required|exists:pm.projects,id', 'name' => 'required|string|max:255', 'description' => 'nullable|string', 'start_date' => 'nullable|date', 'due_date' => 'nullable|date'])->validate();
            $rows[] = ['project_id' => $project->getKey(), 'name' => $record['name'], 'description' => $record['description'] ?? null, 'start_date' => $record['start_date'] ?? null, 'due_date' => $record['due_date'] ?? null];
        }
        fclose($handle);
        $created = DB::connection('pm')->transaction(function () use ($rows): int {
            foreach ($rows as $attributes) Ticket::create($attributes);
            return count($rows);
        });
        return back()->with('status', "$created tugas berhasil diimport.");
    }
}

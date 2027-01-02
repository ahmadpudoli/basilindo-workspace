<?php

namespace App\Modules\ProjectManagement\Http\Controllers;

use App\Modules\CRM\Domain\Models\CrmOpportunity;
use App\Modules\ProjectManagement\Domain\Models\ProjectNote;
use App\Modules\ProjectManagement\Domain\Models\Ticket;
use App\Modules\ProjectManagement\Domain\Models\TicketComment;
use Core\Models\Company;
use App\Modules\ProjectManagement\Domain\Models\Project;
use Core\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Validator;
use Illuminate\Validation\Rule;

class ProjectManagementResourceRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        if ((string) $this->route('resource') !== 'projects' || $this->input('project_link_mode') !== 'opportunity') {
            return;
        }

        $opportunityId = $this->input('crm_opportunity_id');
        if (! is_string($opportunityId) || $opportunityId === '') {
            return;
        }

        $companyId = CrmOpportunity::query()->whereKey($opportunityId)->value('company_id');
        if ($companyId !== null) {
            $this->merge(['company_id' => $companyId]);
        }
    }

    public function rules(): array
    {
        $resource = (string) $this->route('resource');
        $user = $this->user();
        $activeCompanyIds = $user instanceof User ? Company::query()->operationalFor($user)->pluck('companies.id')->all() : [];
        $currentRecord = $this->currentRecord($resource);
        $companyIds = $activeCompanyIds;
        if ($currentRecord instanceof Project && $currentRecord->company_id) $companyIds[] = $currentRecord->company_id;
        $clientCompanyIds = $user instanceof User
            ? Company::query()->visibleTo($user)->where('entity_type', 'company')->where('status', 'active')->whereJsonContains('roles', 'client')->pluck('companies.id')->all()
            : [];
        if ($currentRecord instanceof Project) {
            $currentClientCompanyId = $currentRecord->parties()->where('role', 'client')->where('is_primary', true)->value('company_id');
            if ($currentClientCompanyId) $clientCompanyIds[] = (int) $currentClientCompanyId;
        }
        $projectIds = Project::query()->whereIn('company_id', $activeCompanyIds)->pluck('id')->all();
        $currentProjectId = match (true) {
            $currentRecord instanceof Ticket, $currentRecord instanceof ProjectNote => $currentRecord->project_id,
            default => null,
        };
        if ($currentProjectId) $projectIds[] = $currentProjectId;
        $allowedProjectIds = $currentProjectId ? [$currentProjectId] : $projectIds;
        $ticketIds = Ticket::query()
            ->whereIn('project_id', Project::query()->whereIn('company_id', $activeCompanyIds)->select('id'))
            ->whereIn('id', DB::connection('pm')->table('ticket_users')->where('user_id', $user->getKey())->select('ticket_id'))
            ->pluck('id')->all();
        if ($currentRecord instanceof TicketComment) $ticketIds[] = $currentRecord->ticket_id;

        return match ($resource) {
            'projects' => [
                'company_id' => ['required', Rule::in(array_values(array_unique($companyIds)))], 'name' => ['required', 'string', 'max:255'],
                'project_link_mode' => ['required', Rule::in(['manual', 'opportunity'])],
                'client_company_id' => ['nullable', 'integer', Rule::in(array_values(array_unique($clientCompanyIds))), 'prohibited_if:project_link_mode,opportunity'],
                'crm_opportunity_id' => ['nullable', 'uuid', 'required_if:project_link_mode,opportunity', 'prohibited_unless:project_link_mode,opportunity'],
                'description' => ['nullable', 'string', 'max:10000'], 'ticket_prefix' => ['nullable', 'string', 'max:20'],
                'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'], 'start_date' => ['nullable', 'date'],
                'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            ],
            'tickets' => [
                'project_id' => ['required', Rule::in(array_values(array_unique($allowedProjectIds)))], 'ticket_status_id' => ['nullable', 'exists:pm.ticket_statuses,id'],
                'priority_id' => ['nullable', 'exists:pm.ticket_priorities,id'], 'name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:10000'], 'start_date' => ['nullable', 'date'],
                'due_date' => ['nullable', 'date', 'after_or_equal:start_date'], 'assignees' => ['nullable', 'array'],
                'assignees.*' => ['integer', 'distinct', Rule::exists('core.users', 'id')],
            ],
            'notes' => [
                'project_id' => ['required', Rule::in(array_values(array_unique($allowedProjectIds)))], 'title' => ['required', 'string', 'max:255'],
                'content' => ['required', 'string', 'max:20000'], 'note_date' => ['nullable', 'date'],
            ],
            'comments' => [
                'ticket_id' => ['required', Rule::in(array_values(array_unique($ticketIds)))], 'comment' => ['required', 'string', 'max:10000'],
            ],
            'statuses' => [
                'name' => ['required', 'string', 'max:100'], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'], 'is_completed' => ['sometimes', 'boolean'],
            ],
            'priorities' => [
                'name' => ['required', 'string', 'max:100'], 'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            ],
            default => [],
        };
    }

    public function after(): array
    {
        if ((string) $this->route('resource') !== 'projects' || $this->input('project_link_mode') !== 'opportunity') {
            return [];
        }

        return [function (Validator $validator): void {
            $opportunityId = $this->input('crm_opportunity_id');
            if (! is_string($opportunityId) || $opportunityId === '') return;

            $opportunity = CrmOpportunity::query()->with('account.partyCompany')->find($opportunityId);
            if (! $opportunity || ! Gate::forUser($this->user())->allows('view', $opportunity)) {
                $validator->errors()->add('crm_opportunity_id', 'Opportunity tidak tersedia dalam cakupan akses Anda.');
                return;
            }

            $currentProject = $this->currentRecord('projects');
            if (! $opportunity->won_at) {
                $validator->errors()->add('crm_opportunity_id', 'Pilih Opportunity yang sudah memiliki tanggal Won.');
            }
            if ($currentProject && (string) $opportunity->company_id !== (string) $currentProject->company_id) {
                $validator->errors()->add('crm_opportunity_id', 'Company Opportunity harus sama dengan perusahaan pemilik Project.');
            }
            if ($opportunity->project_id && (! $currentProject || (string) $opportunity->project_id !== (string) $currentProject->getKey())) {
                $validator->errors()->add('crm_opportunity_id', 'Opportunity sudah terhubung ke Project lain.');
            }

            $client = $opportunity->account?->partyCompany;
            $clientIsAvailable = $client
                && in_array('client', (array) $client->roles, true)
                && (string) $client->status === 'active'
                && Company::query()->visibleTo($this->user())->whereKey($client->getKey())->whereJsonContains('roles', 'client')->exists();
            if (! $clientIsAvailable) {
                $validator->errors()->add('crm_opportunity_id', 'Account Opportunity belum terhubung ke Company client aktif yang dapat dipilih. Periksa pemetaan account terlebih dahulu.');
            }
        }];
    }

    private function currentRecord(string $resource): Project|Ticket|ProjectNote|TicketComment|null
    {
        $id = $this->route('id');
        if (! $id) return null;

        return match ($resource) {
            'projects' => Project::query()->find($id),
            'tickets' => Ticket::query()->find($id),
            'notes' => ProjectNote::query()->find($id),
            'comments' => TicketComment::query()->find($id),
            default => null,
        };
    }
}

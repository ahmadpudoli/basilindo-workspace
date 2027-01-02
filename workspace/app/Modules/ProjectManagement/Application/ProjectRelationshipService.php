<?php

namespace App\Modules\ProjectManagement\Application;

use App\Modules\CRM\Domain\Models\CrmOpportunity;
use App\Modules\CRM\Domain\Models\CrmAccount;
use App\Modules\CRM\Domain\Models\CrmContact;
use Core\Models\Company;
use App\Modules\ProjectManagement\Domain\Models\Project;
use Core\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ProjectRelationshipService
{
    public function formOptions(User $user, ?Project $project = null): array
    {
        $clientCompanies = Company::query()
            ->visibleTo($user)
            ->where('entity_type', 'company')
            ->where('status', 'active')
            ->whereJsonContains('roles', 'client')
            ->with('operationalVisibility:id,name,code')
            ->orderBy('name')
            ->get(['id', 'name', 'roles', 'source_system', 'source_database', 'external_id']);

        $primaryClient = $project?->parties()
            ->with('company')
            ->where('role', 'client')
            ->where('is_primary', true)
            ->first()?->company;

        if ($primaryClient && ! $clientCompanies->contains('id', $primaryClient->getKey())) {
            $primaryClient->loadMissing('operationalVisibility:id,name,code');
            $clientCompanies->push($primaryClient);
        }

        $clientCompanyContacts = [];
        $odooClients = $clientCompanies
            ->filter(fn (Company $company): bool => $company->source_system === 'odoo' && filled($company->source_database) && filled($company->external_id))
            ->groupBy('source_database');
        foreach ($odooClients as $sourceDatabase => $companies) {
            $companyByPartnerId = $companies->keyBy(fn (Company $company): string => (string) $company->external_id);
            $companyPartners = DB::connection('core')->table('integration_reference_records')
                ->where('source_system', 'odoo')
                ->where('source_database', $sourceDatabase)
                ->where('entity_type', 'res_partner')
                ->whereIn('external_id', $companyByPartnerId->keys())
                ->get(['external_id', 'payload']);

            foreach ($companyPartners as $companyPartner) {
                $company = $companyByPartnerId->get((string) $companyPartner->external_id);
                $payload = json_decode((string) $companyPartner->payload, true) ?: [];
                if ($company) {
                    $clientCompanyContacts[$company->getKey()] = [
                        'email' => $payload['email'] ?? null,
                        'phone' => $payload['mobile'] ?? $payload['phone'] ?? null,
                    ];
                }
            }
        }

        $clientCompanyPics = [];
        if (Gate::allows('viewAny', CrmAccount::class) && Gate::allows('viewAny', CrmContact::class)) {
            $accounts = CrmAccount::query()
                ->with(['contacts' => fn ($query) => $query->orderBy('name')])
                ->whereIn('party_company_id', $clientCompanies->modelKeys())
                ->when(! $user->hasRole('super_admin'), fn ($query) => $query->whereIn('company_id', $user->companies()->pluck('companies.id')))
                ->orderBy('id')
                ->get();

            $authorizedClientCompanyIds = [];
            foreach ($accounts as $account) {
                if (! Gate::allows('view', $account)) {
                    continue;
                }

                $authorizedClientCompanyIds[] = (int) $account->party_company_id;
                foreach ($account->contacts as $contact) {
                    if (! Gate::allows('view', $contact)) {
                        continue;
                    }

                    $clientCompanyPics[$account->party_company_id][] = [
                        'name' => $contact->name,
                        'email' => $contact->email,
                        'phone' => $contact->phone,
                    ];
                }
            }

            $authorizedClients = $clientCompanies
                ->whereIn('id', array_unique($authorizedClientCompanyIds))
                ->filter(fn (Company $company): bool => $company->source_system === 'odoo' && filled($company->source_database) && filled($company->external_id))
                ->groupBy('source_database');

            foreach ($authorizedClients as $sourceDatabase => $companies) {
                $companyByPartnerId = $companies->keyBy(fn (Company $company): string => (string) $company->external_id);
                $projectedContacts = DB::connection('core')->table('integration_reference_records')
                    ->where('source_system', 'odoo')
                    ->where('source_database', $sourceDatabase)
                    ->where('entity_type', 'res_partner')
                    ->whereIn(DB::raw("payload->>'parent_id'"), $companyByPartnerId->keys())
                    ->get(['display_name', 'payload']);

                foreach ($projectedContacts as $projectedContact) {
                    $payload = json_decode((string) $projectedContact->payload, true) ?: [];
                    $parentId = $payload['parent_id'] ?? null;
                    if (is_array($parentId)) {
                        $parentId = $parentId[0] ?? null;
                    }
                    $company = $parentId === null ? null : $companyByPartnerId->get((string) $parentId);
                    if (! $company) {
                        continue;
                    }

                    $pic = [
                        'name' => $payload['name'] ?? $projectedContact->display_name,
                        'email' => $payload['email'] ?? null,
                        'phone' => $payload['mobile'] ?? $payload['phone'] ?? null,
                    ];
                    $contactKey = strtolower(implode('|', array_map('trim', array_map('strval', $pic))));
                    $existingKeys = collect($clientCompanyPics[$company->getKey()] ?? [])
                        ->map(fn (array $existing): string => strtolower(implode('|', array_map('trim', array_map('strval', $existing)))));
                    if (! $existingKeys->contains($contactKey)) {
                        $clientCompanyPics[$company->getKey()][] = $pic;
                    }
                }
            }
        }

        $operatingCompanyIds = Company::query()->operationalFor($user)->pluck('companies.id');
        if ($project?->company_id && ! $operatingCompanyIds->contains($project->company_id)) {
            $operatingCompanyIds->push($project->company_id);
        }

        $currentOpportunity = $project
            ? CrmOpportunity::query()->with('account.partyCompany')->where('project_id', $project->getKey())->orderBy('id')->first()
            : null;
        $relationshipsReadOnly = $currentOpportunity && ! Gate::allows('view', $currentOpportunity);
        if ($relationshipsReadOnly) {
            $currentOpportunity = null;
        }

        $opportunities = collect();
        if (Gate::allows('viewAny', CrmOpportunity::class)) {
            $opportunityCompanyIds = $project ? collect([$project->company_id]) : $operatingCompanyIds;
            $opportunities = CrmOpportunity::query()
                ->with(['account.partyCompany', 'contact', 'pipelineStage', 'closingStatus'])
                ->whereIn('company_id', $opportunityCompanyIds)
                ->whereNull('deleted_at')
                ->where(function ($query) use ($project): void {
                    $query->whereNull('project_id');
                    if ($project) $query->orWhere('project_id', $project->getKey());
                })
                ->where(function ($query) use ($currentOpportunity): void {
                    $query->whereNotNull('won_at');
                    if ($currentOpportunity) $query->orWhere('id', $currentOpportunity->getKey());
                })
                ->orderBy('name')
                ->get()
                ->filter(fn (CrmOpportunity $opportunity): bool => Gate::allows('view', $opportunity))
                ->map(function (CrmOpportunity $opportunity) use ($clientCompanies, $project): ?array {
                    $client = $opportunity->account?->partyCompany;
                    if (! $client || ! in_array('client', (array) $client->roles, true)) return null;
                    if (! $clientCompanies->contains('id', $client->getKey())) return null;

                    return [
                        'id' => (string) $opportunity->getKey(),
                        'name' => $opportunity->name,
                        'company_id' => (string) $opportunity->company_id,
                        'status' => $opportunity->won_at ? 'Won' : ($opportunity->closingStatus?->name ?? $opportunity->status ?? 'Terhubung saat ini'),
                        'won_at' => $opportunity->won_at?->format('d/m/Y'),
                        'stage' => $opportunity->pipelineStage?->name ?? $opportunity->stage,
                        'closing_status' => $opportunity->closingStatus?->name,
                        'client_company_id' => (string) $client->getKey(),
                        'client_company_name' => $client->name,
                        'contact_name' => $opportunity->contact?->name ?: ($opportunity->email ?: $opportunity->phone),
                        'is_current' => $project && (string) $opportunity->project_id === (string) $project->getKey(),
                    ];
                })
                ->filter()
                ->values();
        }

        return [
            'clientCompanies' => $clientCompanies->sortBy('name')->values(),
            'clientCompanyContacts' => $clientCompanyContacts,
            'clientCompanyPics' => $clientCompanyPics,
            'projectOpportunities' => $opportunities,
            'primaryClientCompanyId' => $primaryClient?->getKey(),
            'currentOpportunityId' => $currentOpportunity?->getKey(),
            'currentOpportunityName' => $currentOpportunity?->name,
            'relationshipsReadOnly' => (bool) $relationshipsReadOnly,
        ];
    }

    public function state(Project $project): array
    {
        return [
            'client_company_id' => $project->parties()->where('role', 'client')->where('is_primary', true)->value('company_id'),
            'crm_opportunity_id' => DB::connection('crm')->table('opportunities')->where('project_id', $project->getKey())->orderBy('id')->value('id'),
        ];
    }

    public function sync(Project $project, string $mode, ?int $clientCompanyId, ?string $opportunityId): void
    {
        $existingLinks = CrmOpportunity::query()->where('project_id', $project->getKey())->get();
        if ($existingLinks->contains(fn (CrmOpportunity $item): bool => ! Gate::allows('view', $item))) {
            return;
        }

        $selectedOpportunityId = $mode === 'opportunity' ? $opportunityId : null;
        $resolvedClientCompanyId = $selectedOpportunityId !== null
            ? CrmOpportunity::query()->with('account')->whereKey($selectedOpportunityId)->first()?->account?->party_company_id
            : $clientCompanyId;

        DB::connection('pm')->transaction(function () use ($project, $resolvedClientCompanyId): void {
            $project->parties()->where('role', 'client')->update(['is_primary' => false]);
            if ($resolvedClientCompanyId === null) return;

            $party = $project->parties()->firstOrNew([
                'company_id' => $resolvedClientCompanyId,
                'role' => 'client',
            ]);
            $party->is_primary = true;
            $party->save();
        });

        DB::connection('crm')->transaction(function () use ($project, $selectedOpportunityId): void {
            $currentlyLinked = CrmOpportunity::query()
                ->where('project_id', $project->getKey())
                ->lockForUpdate()
                ->get();
            $inaccessibleLinked = $currentlyLinked->filter(fn (CrmOpportunity $item): bool => ! Gate::allows('view', $item));

            if ($selectedOpportunityId !== null) {
                if ($inaccessibleLinked->isNotEmpty()) {
                    throw ValidationException::withMessages(['crm_opportunity_id' => 'Relasi Pipeline project ini tidak dapat diubah dalam cakupan akses Anda.']);
                }
                $opportunity = CrmOpportunity::query()->whereKey($selectedOpportunityId)->lockForUpdate()->first();
                if (! $opportunity) {
                    throw ValidationException::withMessages(['crm_opportunity_id' => 'Opportunity tidak ditemukan.']);
                }
                if ($opportunity->project_id !== null && (string) $opportunity->project_id !== (string) $project->getKey()) {
                    throw ValidationException::withMessages(['crm_opportunity_id' => 'Opportunity sudah terhubung ke project lain.']);
                }
                if (! $opportunity->won_at && ! $currentlyLinked->contains('id', $opportunity->getKey())) {
                    throw ValidationException::withMessages(['crm_opportunity_id' => 'Hanya Opportunity dengan tanggal Won yang dapat dihubungkan.']);
                }

                CrmOpportunity::query()
                    ->where('project_id', $project->getKey())
                    ->where('id', '!=', $opportunity->getKey())
                    ->update(['project_id' => null, 'updated_at' => now()]);

                if ((string) $opportunity->project_id !== (string) $project->getKey()) {
                    $opportunity->forceFill(['project_id' => $project->getKey()])->save();
                }
            } else {
                $detachableIds = $currentlyLinked
                    ->filter(fn (CrmOpportunity $item): bool => Gate::allows('view', $item))
                    ->modelKeys();
                if ($detachableIds !== []) {
                    CrmOpportunity::query()->where('project_id', $project->getKey())->whereIn('id', $detachableIds)
                        ->update(['project_id' => null, 'updated_at' => now()]);
                }
            }
        });
    }
}

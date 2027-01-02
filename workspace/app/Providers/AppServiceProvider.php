<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Livewire\Livewire;
use App\Modules\DocumentManagement\Livewire\DocumentMetadataFields;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Event;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Queue\Events\Looping;
use App\Modules\Core\Domain\Models\QueueJobLog;
use App\Modules\Core\Notifications\Services\EmailNotificationDispatcher;
use App\Modules\Core\Notifications\Jobs\SendWebPushNotification;
use App\Modules\ProjectManagement\Domain\Models\Notification;
use Core\Models\Role;
use App\Modules\ProjectManagement\Domain\Models\Project;
use Core\Models\User;
use Core\Models\Company;
use App\Modules\Core\Application\Services\Audit\AuditModelObserver;
use App\Modules\Core\Policies\RolePolicy;
use App\Modules\Core\Policies\UserPolicy;
use App\Modules\Core\Policies\OrganizationUnitPolicy;
use App\Modules\Company\Policies\CompanyPolicy;
use App\Modules\Company\Policies\VendorPolicy;
use Core\Models\Vendor;
use App\Modules\CRM\Domain\Models\CrmAccount;
use App\Modules\CRM\Domain\Models\CrmActivity;
use App\Modules\CRM\Domain\Models\CrmContact;
use App\Modules\CRM\Domain\Models\CrmLead;
use App\Modules\CRM\Domain\Models\CrmOpportunity;
use App\Modules\CRM\Policies\CrmAccountPolicy;
use App\Modules\CRM\Policies\CrmActivityPolicy;
use App\Modules\CRM\Policies\CrmContactPolicy;
use App\Modules\CRM\Policies\CrmLeadPolicy;
use App\Modules\CRM\Policies\CrmOpportunityPolicy;
use App\Modules\DocumentManagement\Domain\Models\Bundle;
use App\Modules\DocumentManagement\Domain\Models\Document;
use App\Modules\DocumentManagement\Domain\Models\DocumentType;
use App\Modules\DocumentManagement\Policies\BundlePolicy;
use App\Modules\DocumentManagement\Policies\DocumentPolicy;
use App\Modules\DocumentManagement\Policies\DocumentTypePolicy;
use App\Modules\ProjectManagement\Domain\Models\Ticket;
use App\Modules\ProjectManagement\Policies\ProjectPolicy;
use App\Modules\ProjectManagement\Policies\TicketPolicy;
use App\Modules\HRIS\Domain\Models\Employee;
use App\Modules\HRIS\Domain\Models\EmployeeDocument;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\LeaveRequest;
use App\Modules\HRIS\Application\Services\EmployeePolicy;
use App\Modules\HRIS\Application\Services\LeaveRequestPolicy;
use App\Modules\HRIS\Application\Services\OvertimePolicy;
use App\Modules\HRIS\Application\Services\ClaimPolicy;
use App\Modules\HRIS\Application\Services\EmployeeDocumentPolicy;
use App\Modules\HRIS\Application\Services\HrisHolidayPolicy;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void {}

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        \Illuminate\Support\Facades\Auth::provider('email-bound-eloquent', function ($app, array $config) {
            return new \App\Modules\Core\Infrastructure\EmailBoundUserProvider($app['hash'], $config['model']);
        });
        \Illuminate\Support\Facades\Validator::extend('current_workspace_password', function ($attribute, $value) {
            $user = auth()->user();
            return $user && app('hash')->check(
                \App\Modules\Core\Application\Services\PasswordInput::combine($user->email, (string) $value),
                $user->getAuthPassword(),
            );
        }, 'Password akun tidak sesuai.');
        \Illuminate\Support\Facades\View::composer('*', function ($view): void {
            $view->with('workspaceBranding', app(\App\Modules\Core\Application\Services\WorkspaceBranding::class));
        });
        \Illuminate\Support\Facades\View::composer('layouts.app', function ($view): void {
            $user = auth()->user();
            $visibility = app(\App\Modules\Core\Application\Services\AnnouncementVisibility::class);
            $context = $visibility->moduleForCurrentRoute();
            $announcements = $user
                ? $visibility->visibleTo($user, $context)
                : collect();
            $view->with('workspaceAnnouncements', $announcements);
            $view->with('workspaceAnnouncementContext', $context);
        });
        Paginator::useBootstrapFive();
        Event::listen(Looping::class, function (Looping $event): void {
            $groups = array_filter(array_map('trim', explode(',', (string) getenv('WORKSPACE_WORKER_GROUPS'))));
            if ($groups === []) {
                $arguments = implode(' ', $_SERVER['argv'] ?? []);
                if (preg_match('/(?:^|\s)--queue(?:=|\s+)([^\s]+)/', $arguments, $matches)) {
                    $queues = array_filter(array_map('trim', explode(',', $matches[1])));
                    foreach ((array) config('workers.groups', []) as $group => $definition) {
                        if (array_intersect($queues, $definition['queues'] ?? [])) {
                            $groups[] = (string) $group;
                        }
                    }
                }
            }
            foreach (array_unique($groups) as $group) {
                \App\Modules\Core\Application\Services\SystemDiagnosticsService::recordWorkerHeartbeat($group);
            }
        });
        Notification::created(function (Notification $notification): void {
            app(EmailNotificationDispatcher::class)->dispatch($notification);
            if (filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'))) {
                SendWebPushNotification::dispatch(
                    (int) $notification->user_id,
                    (string) $notification->title,
                    (string) $notification->message,
                    (array) ($notification->data ?? []),
                )->afterCommit();
            }
        });
        Event::listen(JobQueued::class, function (JobQueued $event): void {
            $jobName = is_object($event->job) ? $event->job::class : (string) ($event->job ?: 'Queued job');
            QueueJobLog::create(['job_id' => $event->id, 'connection_name' => $event->connectionName, 'queue_name' => $event->queue, 'job_name' => $jobName, 'status' => 'queued', 'queued_at' => now()]);
        });
        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            $job = $event->job; $log = QueueJobLog::query()->where('job_id', $job->getJobId())->latest()->first();
            ($log ?: QueueJobLog::create(['job_id' => $job->getJobId(), 'connection_name' => $event->connectionName, 'queue_name' => $job->getQueue(), 'job_name' => $job->resolveName()]))->update(['status' => 'processing', 'started_at' => now(), 'attempts' => $job->attempts()]);
        });
        Event::listen(JobProcessed::class, function (JobProcessed $event): void {
            $log = QueueJobLog::query()->where('job_id', $event->job->getJobId())->latest()->first();
            $log?->update(['status' => 'succeeded', 'finished_at' => now(), 'attempts' => $event->job->attempts()]);
        });
        Event::listen(JobExceptionOccurred::class, function (JobExceptionOccurred $event): void {
            $log = QueueJobLog::query()->where('job_id', $event->job->getJobId())->latest()->first();
            $log?->update(['status' => 'failed', 'finished_at' => now(), 'attempts' => $event->job->attempts(), 'error_message' => substr($event->exception->getMessage(), 0, 2000)]);
        });
        Event::listen(JobFailed::class, function (JobFailed $event): void {
            $log = QueueJobLog::query()->where('job_id', $event->job->getJobId())->latest()->first();
            $jobMaxAttempts = $event->job->maxTries();
            $maxAttempts = $jobMaxAttempts === 0
                ? null
                : ($jobMaxAttempts ?? (int) config('workers.max_attempts', 3));
            $log?->update(['status' => 'failed', 'finished_at' => now(), 'attempts' => $event->job->attempts(), 'max_attempts' => $maxAttempts, 'failed_job_uuid' => $event->job->uuid(), 'error_message' => substr($event->exception->getMessage(), 0, 2000)]);
        });
        Livewire::component('document-metadata-fields', DocumentMetadataFields::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(\Core\Models\OrganizationUnit::class, OrganizationUnitPolicy::class);
        Gate::policy(Company::class, CompanyPolicy::class);
        Gate::policy(Vendor::class, VendorPolicy::class);
        Gate::policy(CrmAccount::class, CrmAccountPolicy::class);
        Gate::policy(CrmActivity::class, CrmActivityPolicy::class);
        Gate::policy(CrmContact::class, CrmContactPolicy::class);
        Gate::policy(CrmLead::class, CrmLeadPolicy::class);
        Gate::policy(CrmOpportunity::class, CrmOpportunityPolicy::class);
        Gate::policy(Bundle::class, BundlePolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(DocumentType::class, DocumentTypePolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(EmployeeDocument::class, EmployeeDocumentPolicy::class);
        Gate::policy(HrisHoliday::class, HrisHolidayPolicy::class);
        Gate::policy(LeaveRequest::class, LeaveRequestPolicy::class);
        Gate::policy(\App\Modules\HRIS\Domain\Models\OvertimeRequest::class, OvertimePolicy::class);
        Gate::policy(\App\Modules\HRIS\Domain\Models\Claim::class, ClaimPolicy::class);

        // Temporary upload Livewire disimpan pada folder private di MinIO/S3.
        config([
            'livewire.temporary_file_upload.disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK', 's3'),
            'livewire.temporary_file_upload.directory' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DIRECTORY', 'workspace-tmp'),
        ]);

        foreach ([
            \Core\Models\Company::class,
            \Core\Models\Vendor::class,
            \App\Modules\ProjectManagement\Domain\Models\Project::class,
            \Core\Models\OrganizationUnit::class,
            \App\Modules\CRM\Domain\Models\CrmAccount::class,
            \App\Modules\CRM\Domain\Models\CrmContact::class,
            \App\Modules\CRM\Domain\Models\CrmLead::class,
            \App\Modules\CRM\Domain\Models\CrmOpportunity::class,
            \App\Modules\CRM\Domain\Models\CrmPipelineStage::class,
            \App\Modules\CRM\Domain\Models\CrmClosingStatus::class,
            \App\Modules\CRM\Domain\Models\CrmTeam::class,
            \App\Modules\CRM\Domain\Models\CrmActivity::class,
            \App\Modules\ProjectManagement\Domain\Models\Ticket::class,
            \App\Modules\ProjectManagement\Domain\Models\Epic::class,
            \App\Modules\ProjectManagement\Domain\Models\ProjectNote::class,
            \App\Modules\ProjectManagement\Domain\Models\TicketStatus::class,
            \App\Modules\ProjectManagement\Domain\Models\TicketPriority::class,
            \App\Modules\ProjectManagement\Domain\Models\TicketComment::class,
            \App\Modules\ProjectManagement\Domain\Models\Notification::class,
            \App\Modules\HRIS\Domain\Models\Employee::class,
            \App\Modules\HRIS\Domain\Models\EmployeeDocument::class,
            \App\Modules\HRIS\Domain\Models\LeaveRequest::class,
            \App\Modules\HRIS\Domain\Models\LeaveRequestDate::class,
            \App\Modules\HRIS\Domain\Models\OvertimeRequest::class,
            \App\Modules\HRIS\Domain\Models\OvertimeRequestEntry::class,
            \App\Modules\HRIS\Domain\Models\Claim::class,
            \App\Modules\HRIS\Domain\Models\HrisSetting::class,
            \App\Modules\HRIS\Domain\Models\HrisWorkflowApprover::class,
            \App\Modules\HRIS\Domain\Models\ApprovalEvent::class,
            \App\Modules\HRIS\Domain\Models\ClaimExpenseItem::class,
            \App\Modules\HRIS\Domain\Models\ClaimExpenseAttachment::class,
            \App\Modules\HRIS\Domain\Models\PayrollPeriod::class,
            \App\Modules\HRIS\Domain\Models\PayrollOvertimeEntry::class,
            \App\Modules\DocumentManagement\Domain\Models\DocumentVersion::class,
            \App\Modules\DocumentManagement\Domain\Models\Bundle::class,
            \App\Modules\DocumentManagement\Domain\Models\DocumentParty::class,
            \App\Modules\DocumentManagement\Domain\Models\VerificationCase::class,
            \App\Modules\DocumentManagement\Domain\Models\VerificationItem::class,
            \App\Modules\Integration\Domain\Models\IntegrationSyncRun::class,
            \App\Modules\Core\Domain\Models\SavedSearch::class,
            \App\Modules\Core\Notifications\Models\WebPushSubscription::class,
        ] as $auditedModel) {
            if (class_exists($auditedModel)) {
                $auditedModel::observe(AuditModelObserver::class);
            }
        }

    }
}

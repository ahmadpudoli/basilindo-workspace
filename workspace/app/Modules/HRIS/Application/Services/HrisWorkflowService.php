<?php

namespace App\Modules\HRIS\Application\Services;

use App\Modules\Core\Notifications\Services\NotificationLinkResolver;
use App\Modules\HRIS\Domain\Models\ApprovalEvent;
use App\Modules\HRIS\Domain\Models\Claim;
use App\Modules\HRIS\Domain\Models\LeaveRequest;
use App\Modules\HRIS\Domain\Models\OvertimeRequest;
use App\Modules\HRIS\Domain\Models\HrisWorkflowApprover;
use App\Modules\ProjectManagement\Domain\Models\Notification;
use Core\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HrisWorkflowService
{
    public function notify(int $userId, string $title, string $message, array $data = []): void
    {
        if (! User::query()->whereKey($userId)->exists()) return;
        $data = $this->enrichRequestData($data);
        $data['url'] = app(NotificationLinkResolver::class)->url($data) ?? url('/dashboard');
        Notification::create(['user_id' => $userId, 'type' => 'hris', 'title' => $title, 'message' => $message, 'data' => $data]);
    }

    public function decide(object $request, string $requestType, string $step, string $action, User $actor, ?string $comment = null, ?string $revisionType = null): object
    {
        $allowed = ['approve', 'reject', 'request_revision'];
        if (! in_array($action, $allowed, true)) throw ValidationException::withMessages(['action' => 'Aksi approval tidak valid.']);
        if ($action === 'reject' && blank($comment)) throw ValidationException::withMessages(['comment' => 'Alasan penolakan wajib diisi.']);
        if ($action === 'request_revision' && (! in_array($requestType, ['leave', 'overtime', 'claim'], true) || blank($comment))) throw ValidationException::withMessages(['comment' => 'Alasan revisi wajib diisi.']);
        if ($action === 'request_revision' && ! in_array($revisionType, ['substantive', 'administrative'], true)) throw ValidationException::withMessages(['revision_type' => 'Jenis revisi wajib dipilih.']);
        if ($action === 'request_revision' && $requestType === 'claim' && ! in_array($step, ['manager', 'finance', 'final'], true)) throw ValidationException::withMessages(['step' => 'Revisi claim hanya dapat diminta oleh Atasan, Finance, atau Approver final.']);
        return DB::connection('hris')->transaction(function () use ($request, $requestType, $step, $action, $actor, $comment, $revisionType): object {
            $statusMap = [
                'leave_manager' => ['approve' => 'pending_hr', 'reject' => 'rejected'],
                'leave_hr' => ['approve' => 'approved', 'reject' => 'rejected'],
                'overtime_manager' => ['approve' => 'pending_hr', 'reject' => 'rejected'],
                'overtime_hr' => ['approve' => 'approved', 'reject' => 'rejected'],
                'claim_manager' => ['approve' => 'pending_finance', 'reject' => 'rejected'],
                'claim_finance' => ['approve' => 'approved', 'reject' => 'rejected'],
                'claim_final' => ['approve' => 'approved', 'reject' => 'rejected'],
            ];
            $key = $requestType.'_'.$step;
            if (! isset($statusMap[$key])) throw ValidationException::withMessages(['step' => 'Tahap workflow tidak valid.']);
            $expectedClaimStatus = ['manager' => 'pending_manager', 'finance' => 'pending_finance', 'final' => 'pending_final'][$step] ?? null;
            if (($requestType === 'claim' && $request->status !== $expectedClaimStatus) || (in_array($requestType, ['leave', 'overtime'], true) && (($step === 'manager' && $request->status !== 'pending_manager') || ($step === 'hr' && $request->status !== 'pending_hr')))) throw ValidationException::withMessages(['step' => 'Pengajuan tidak berada pada tahap approval yang sesuai.']);
            $workflowKey = in_array($requestType, ['leave', 'overtime'], true) ? 'leave_sick' : $requestType;
            $configuredStep = $requestType === 'claim' && $step === 'finance' ? 'finance' : $step;
            if (in_array($configuredStep, ['hr', 'finance', 'final'], true) && ! in_array((int) $actor->getKey(), HrisWorkflowApprover::approverIds((int) $request->company_id, $workflowKey, $configuredStep), true)) {
                throw ValidationException::withMessages(['step' => 'Anda bukan approver yang ditetapkan untuk perusahaan ini.']);
            }
            if ($action === 'request_revision') {
                $request->forceFill(['status' => 'needs_revision', 'revision_requested_by' => $actor->getKey(), 'revision_requested_role' => $step, 'revision_type' => $revisionType, 'revision_reason' => $comment, 'revision_requested_at' => now(), 'decision_reason' => $comment])->save();
                ApprovalEvent::create(['request_type' => $requestType, 'request_id' => $request->getKey(), 'step' => $step, 'action' => 'request_revision', 'actor_id' => $actor->getKey(), 'comment' => $comment, 'created_at' => now('UTC')]);
                $requesterUserId = $request->requester_user_id ?: $request->employee?->user_id;
                if ($requesterUserId) {
                    $requestLabel = $this->requestLabel($requestType, $request);
                    $actorName = $actor->name ?: $actor->email;
                    $stepLabel = $this->stepLabel($step);
                    $revisionLabel = $revisionType === 'administrative' ? 'administrasi' : 'substansi';
                    $this->notify((int) $requesterUserId, "Revisi {$revisionLabel} diminta oleh {$stepLabel}: {$requestLabel}", "{$requestLabel} dikembalikan oleh {$actorName} sebagai {$stepLabel} untuk revisi {$revisionLabel}. Pengajuan menunggu perbaikan dari Anda. Catatan: {$comment}", ['request_type' => $requestType, 'request_id' => $request->getKey(), 'status' => 'needs_revision', 'action' => 'request_revision', 'revision_type' => $revisionType, 'actor_id' => $actor->getKey(), 'actor_name' => $actorName, 'step' => $step]);
                }
                return $request;
            }
            $nextStatus = $statusMap[$key][$action];
            if ($requestType === 'claim' && $step === 'finance' && $action === 'approve') {
                $claimService = app(ClaimService::class);
                if ($request->type === 'cash_advance') $nextStatus = 'awaiting_accountability';
                elseif ($claimService->requiresFinalApproval($request)) {
                    if (! $claimService->finalApproverConfigured($request)) throw ValidationException::withMessages(['step' => 'Approver final untuk threshold perusahaan ini belum dikonfigurasi.']);
                    $nextStatus = 'pending_final';
                } else $nextStatus = 'approved';
            }
            if ($requestType === 'claim' && $step === 'final' && $action === 'approve') $nextStatus = 'approved';
            $request->status = $nextStatus;
            if ($requestType === 'claim' && $request->type === 'reimbursement' && $nextStatus === 'approved') {
                $request->payment_status ??= 'pending_payment';
            }
            $field = $step.'_approved_by'; $time = $step.'_approved_at';
            if ($action === 'approve') $request->forceFill([$field => $actor->getKey(), $time => now()]);
            $request->forceFill(['decision_reason' => $comment]);
            $request->save();
            ApprovalEvent::create(['request_type' => $requestType, 'request_id' => $request->getKey(), 'step' => $step, 'action' => $action, 'actor_id' => $actor->getKey(), 'comment' => $comment, 'created_at' => now('UTC')]);
            $requestLabel = $this->requestLabel($requestType, $request);
            $actorName = $actor->name ?: $actor->email;
            $stepLabel = $this->stepLabel($step);
            $decisionLabel = $action === 'approve' ? 'disetujui' : 'ditolak';
            if ($action === 'reject') {
                $decisionMessage = "{$requestLabel} ditolak oleh {$actorName} sebagai {$stepLabel}.";
            } else {
                $decisionMessage = match ($request->status) {
                    'pending_hr' => "{$requestLabel} disetujui oleh {$actorName} sebagai {$stepLabel} dan diteruskan ke tahap persetujuan HR.",
                    'pending_finance' => "{$requestLabel} disetujui oleh {$actorName} sebagai {$stepLabel} dan diteruskan ke tahap persetujuan Finance.",
                    'pending_final' => "{$requestLabel} disetujui oleh {$actorName} sebagai {$stepLabel} dan diteruskan ke persetujuan akhir oleh Approver final.",
                    'awaiting_accountability' => "{$requestLabel} disetujui oleh {$actorName} sebagai {$stepLabel} dan kini menunggu pertanggungjawaban.",
                    'approved' => "{$requestLabel} disetujui oleh {$actorName} sebagai {$stepLabel}. Persetujuan workflow telah selesai.",
                    default => "{$requestLabel} {$decisionLabel} oleh {$actorName} sebagai {$stepLabel}.",
                };
            }
            if (filled($comment)) $decisionMessage .= " Catatan: {$comment}";
            if ($request->employee?->user_id) $this->notify($request->employee->user_id, ucfirst($decisionLabel)." oleh {$stepLabel}: {$requestLabel}", $decisionMessage, ['request_type' => $requestType, 'request_id' => $request->getKey(), 'status' => $request->status, 'action' => $action, 'actor_id' => $actor->getKey(), 'actor_name' => $actorName, 'step' => $step]);
            if ($action === 'approve' && $step === 'manager' && in_array($request->status, ['pending_hr', 'pending_finance'], true)) {
                $configuredStep = $request->status === 'pending_finance' ? 'finance' : 'hr';
                $nextStepLabel = $configuredStep === 'finance' ? 'Finance' : 'HR';
                foreach (HrisWorkflowApprover::approverIds((int) $request->company_id, $workflowKey, $configuredStep) as $approverId) {
                    $this->notify($approverId, "Persetujuan {$nextStepLabel} diperlukan: {$requestLabel}", "{$requestLabel} disetujui oleh {$actorName} sebagai Atasan dan sekarang menunggu persetujuan {$nextStepLabel}.", ['request_type' => $requestType, 'request_id' => $request->getKey(), 'status' => $request->status, 'action' => 'pending_approval', 'approval' => true, 'actor_id' => $actor->getKey(), 'actor_name' => $actorName, 'step' => $configuredStep]);
                }
            }
            if ($action === 'approve' && $requestType === 'claim' && $step === 'finance' && $request->status === 'pending_final') {
                foreach (HrisWorkflowApprover::approverIds((int) $request->company_id, 'claim', 'final') as $approverId) $this->notify($approverId, "Persetujuan Approver final diperlukan: {$requestLabel}", "{$requestLabel} memerlukan approval final berdasarkan ambang nominal.", ['request_type' => 'claim', 'request_id' => $request->getKey(), 'status' => $request->status, 'action' => 'pending_approval', 'approval' => true, 'step' => 'final']);
            }
            return $request;
        });
    }

    private function requestLabel(string $requestType, object $request): string
    {
        $label = match ($requestType) {
            'leave' => $request->type === 'sick' ? 'Pengajuan sakit' : 'Pengajuan cuti',
            'overtime' => 'Pengajuan lembur',
            'claim' => $request->type === 'cash_advance' ? 'Pengajuan cash advance' : 'Pengajuan reimbursement',
            default => 'Pengajuan HRIS',
        };

        return filled($request->request_number ?? null) ? $label.' ['.$request->request_number.']' : $label;
    }

    private function enrichRequestData(array $data): array
    {
        $requestType = $data['request_type'] ?? null;
        $requestId = $data['request_id'] ?? null;
        if (! is_string($requestType) || ! filled($requestId)) return $data;

        $request = match ($requestType) {
            'leave' => LeaveRequest::query()->with('employee')->find($requestId),
            'overtime' => OvertimeRequest::query()->with('employee')->find($requestId),
            'claim' => Claim::query()->with('employee')->find($requestId),
            default => null,
        };
        if (! $request) return $data;

        $data['request_number'] ??= $request->request_number;
        $data['requester_name'] ??= $request->employee?->full_name;
        $data['request_label'] ??= $this->requestLabel($requestType, $request);
        $data['email_category'] ??= match ($requestType) {
            'leave' => 'leave_sick',
            'overtime' => 'overtime',
            'claim' => $request->type === 'cash_advance' ? 'cash_advance' : 'reimbursement',
            default => 'other',
        };
        if ($requestType === 'claim') $data['claim_type'] ??= $request->type;

        return $data;
    }

    private function stepLabel(string $step): string
    {
        return match ($step) {
            'manager' => 'Atasan',
            'hr' => 'HR',
            'finance' => 'Finance',
            'final' => 'Approver final',
            default => ucfirst($step),
        };
    }
}

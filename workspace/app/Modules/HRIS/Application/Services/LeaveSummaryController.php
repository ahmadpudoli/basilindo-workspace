<?php

namespace App\Modules\HRIS\Application\Services;

use App\Http\Controllers\Controller;
use App\Modules\Core\Application\Services\Audit\AuditLogger;
use App\Modules\HRIS\Domain\Models\HrisHoliday;
use App\Modules\HRIS\Domain\Models\LeaveRequest as LeaveRequestModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class LeaveSummaryController extends Controller
{
    public function show(Request $request, LeaveRequestModel $leaveRequest, AuditLogger $audit): View
    {
        Gate::authorize('view', $leaveRequest);
        $audit->record('hris.leave_request.viewed', $leaveRequest, (int) $leaveRequest->company_id, ['view' => 'summary']);
        $leaveRequest->load(['employee.company', 'employee.organizationUnit', 'approvalEvents', 'dates']);
        $requestedDates = $leaveRequest->dates
            ->map(fn ($date): ?string => $date->leave_date?->toDateString())
            ->filter()
            ->values();
        $holidayDates = $requestedDates->isEmpty()
            ? collect()
            : HrisHoliday::query()
                ->where('is_active', true)
                ->forCompany((int) $leaveRequest->company_id)
                ->whereIn('holiday_date', $requestedDates)
                ->get(['holiday_date', 'name'])
                ->keyBy(fn (HrisHoliday $holiday): string => $holiday->holiday_date->toDateString());

        $disk = Storage::disk(config('filesystems.default', 's3'));
        $hasSupportingDocument = filled($leaveRequest->supporting_document_id)
            && $disk->exists((string) $leaveRequest->supporting_document_id);
        $supportingMimeType = $hasSupportingDocument
            ? ($disk->mimeType((string) $leaveRequest->supporting_document_id) ?: 'application/octet-stream')
            : null;
        if ($hasSupportingDocument && strtolower(pathinfo((string) $leaveRequest->supporting_document_id, PATHINFO_EXTENSION)) === 'pdf') {
            $supportingMimeType = 'application/pdf';
        }
        $canPreviewSupportingDocument = $supportingMimeType === 'application/pdf'
            || str_starts_with((string) $supportingMimeType, 'image/');
        $detailContext = 'summary';
        $showRequesterActions = false;

        return view('modules.hris-leave-show-detail', compact(
            'leaveRequest',
            'hasSupportingDocument',
            'supportingMimeType',
            'canPreviewSupportingDocument',
            'detailContext',
            'showRequesterActions',
            'holidayDates',
        ));
    }
}

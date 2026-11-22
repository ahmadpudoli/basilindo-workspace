<?php

namespace App\Modules\HRIS\Application\Services;

use Illuminate\Foundation\Http\FormRequest;

class OvertimePayrollEntriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('super_admin') || (bool) $this->user()?->can('manage_hris_payroll');
    }

    public function rules(): array
    {
        return [
            'request_ids' => ['required', 'array', 'min:1', 'max:100'],
            'request_ids.*' => ['required', 'string', 'size:26', 'distinct:strict', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i'],
        ];
    }
}

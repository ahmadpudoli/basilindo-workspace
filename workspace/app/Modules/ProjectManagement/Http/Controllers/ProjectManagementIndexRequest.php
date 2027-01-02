<?php

namespace App\Modules\ProjectManagement\Http\Controllers;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectManagementIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:120'],
            'company_id' => ['nullable', 'integer'],
            'integration_source' => ['nullable', 'in:odoo,local'],
            'project_id' => ['nullable', 'integer'],
            'ticket_id' => ['nullable', 'integer'],
            'ticket_status_id' => ['nullable', 'integer'],
            'priority_id' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'sort' => ['nullable', 'string', 'max:40'],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'limit' => ['nullable', Rule::in(['10', '25', '50', '100', 10, 25, 50, 100])],
        ];
    }
}

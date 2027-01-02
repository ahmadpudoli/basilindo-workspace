<?php

namespace App\Modules\HRIS\Application\Services;

use Illuminate\Foundation\Http\FormRequest;

class OvertimeRequestForm extends FormRequest
{
    public function authorize(): bool { return true; }

    protected function prepareForValidation(): void
    {
        $entries = $this->input('entries');
        if (is_array($entries)) {
            $entries = array_map(static function (mixed $entry): mixed {
                if (is_array($entry) && ! filled($entry['day_type'] ?? null)) $entry['day_type'] = 'workday';
                return $entry;
            }, $entries);
            $this->merge(['entries' => $entries]);
        }

        if ($this->input('overtime_type') !== 'external_project') {
            $this->merge(['work_reference_type' => 'none']);
            return;
        }

        $this->merge(['work_reference_type' => $this->input('work_reference_type') ?: (filled($this->input('opportunity_id')) ? 'opportunity' : (filled($this->input('project_id')) ? 'project' : 'none'))]);
    }

    public function rules(): array
    {
        return [
            'action' => [$this->expectsJson() ? 'required' : 'nullable', 'in:draft,submit'],
            'request_number' => ['nullable', 'string', 'max:100'],
            'employee_id' => ['nullable', 'string', 'size:26'],
            'overtime_type' => ['required', 'in:internal,external_project'],
            'work_reference_type' => ['required_if:overtime_type,external_project', 'in:project,opportunity,none'],
            'project_id' => ['exclude_unless:work_reference_type,project', 'nullable', 'integer', 'min:1'],
            'opportunity_id' => ['exclude_unless:work_reference_type,opportunity', 'nullable', 'uuid'],
            'work_location' => ['nullable', 'string', 'max:150'],
            'reason' => ['nullable', 'string', 'max:2000'],
            'entries' => ['required', 'array', 'min:1', 'max:31'],
            'entries.*.day_type' => ['required', 'in:workday,holiday'],
            'entries.*.start_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'entries.*.end_at' => ['required', 'date_format:Y-m-d\\TH:i'],
            'entries.*.work_description' => ['required', 'string', 'max:2000'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            foreach ($this->input('entries', []) as $index => $entry) {
                if (! is_array($entry)) continue;

                $start = $entry['start_at'] ?? null;
                $end = $entry['end_at'] ?? null;
                if (! is_string($start) || ! is_string($end)
                    || ! preg_match('/^\\d{4}-\\d{2}-\\d{2}T(?:[01]\\d|2[0-3]):[0-5]\\d$/', $start)
                    || ! preg_match('/^\\d{4}-\\d{2}-\\d{2}T(?:[01]\\d|2[0-3]):[0-5]\\d$/', $end)) continue;

                if (substr($start, 0, 10) > now()->toDateString()) {
                    $validator->errors()->add("entries.{$index}.start_at", 'Tanggal mulai lembur tidak boleh setelah hari ini.');
                }
                if ($end <= $start) {
                    $validator->errors()->add("entries.{$index}.end_at", 'Tanggal dan waktu selesai harus setelah tanggal dan waktu mulai.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'action.required' => 'Pilih Simpan draft atau Kirim pengajuan.',
            'action.in' => 'Aksi pengajuan tidak valid. Silakan pilih Simpan draft atau Kirim pengajuan.',
            'overtime_type.required' => 'Jenis lembur wajib dipilih.',
            'overtime_type.in' => 'Jenis lembur tidak valid.',
            'work_reference_type.required_if' => 'Referensi pekerjaan wajib dipilih untuk lembur external/project.',
            'project_id.*' => 'Project yang dipilih tidak valid.',
            'opportunity_id.uuid' => 'Opportunity yang dipilih tidak valid.',
            'entries.required' => 'Minimal satu rincian lembur harus diisi.',
            'entries.min' => 'Minimal satu rincian lembur harus diisi.',
            'entries.max' => 'Rincian lembur tidak boleh lebih dari 31 baris.',
            'entries.*.day_type.required' => 'Jenis hari lembur wajib dipilih.',
            'entries.*.day_type.in' => 'Jenis hari lembur tidak valid.',
            'entries.*.start_at.required' => 'Tanggal dan waktu mulai wajib diisi.',
            'entries.*.start_at.date_format' => 'Tanggal dan waktu mulai tidak valid.',
            'entries.*.end_at.required' => 'Tanggal dan waktu selesai wajib diisi.',
            'entries.*.end_at.date_format' => 'Tanggal dan waktu selesai tidak valid.',
            'entries.*.work_description.required' => 'Uraian pekerjaan wajib diisi.',
            'entries.*.work_description.max' => 'Uraian pekerjaan maksimal 2.000 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'entries.*.day_type' => 'jenis hari lembur',
            'entries.*.start_at' => 'tanggal dan waktu mulai',
            'entries.*.end_at' => 'tanggal dan waktu selesai',
            'entries.*.work_description' => 'uraian pekerjaan',
        ];
    }

}

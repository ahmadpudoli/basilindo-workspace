<?php

namespace App\Modules\HRIS\Application\Services;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ClaimRequestForm extends FormRequest
{
    public function authorize(): bool { return true; }
    protected function prepareForValidation(): void
    {
        $items = $this->input('items');
        if (is_array($items)) {
            foreach ($items as $index => $item) {
                if (! is_array($item) || ! is_string($item['amount'] ?? null)) continue;
                $amount = trim($item['amount']);
                if (str_contains($amount, ',')) {
                    if (preg_match('/^\d{1,3}(?:\.\d{3})*(?:,\d{1,2})?$/', $amount) || preg_match('/^\d+(?:,\d{1,2})?$/', $amount)) {
                        $items[$index]['amount'] = str_replace(',', '.', str_replace('.', '', $amount));
                    }
                } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $amount)) {
                    $items[$index]['amount'] = str_replace('.', '', $amount);
                }
            }
            $this->merge(['items' => $items]);
        }

        if (! $this->filled('items') && $this->filled('category')) {
            $this->merge(['items' => [[
                'category' => $this->input('category'),
                'description' => $this->input('purpose'),
                'currency' => $this->input('currency', 'IDR'),
                'amount' => $this->input('amount'),
                'attachment_reference' => $this->input('supporting_document_id'),
            ]]]);
        }
    }

    public function rules(): array
    {
        return [
            'action' => ['nullable', 'in:draft,submit'],
            'request_number' => ['nullable', 'string', 'regex:/^HRIS-CLAIM-[0-9]{8}-[A-Z0-9]{10}$/'],
            'employee_id' => ['nullable', 'string', 'size:26'],
            'type' => ['required', 'in:reimbursement,cash_advance'],
            'expense_scope' => ['required', 'in:internal,external_project'],
            'work_reference_type' => ['required_if:expense_scope,external_project', 'in:project,opportunity,none'],
            'department' => ['nullable', 'string', 'max:150'],
            'project_id' => ['nullable', 'integer'],
            'opportunity_id' => ['nullable', 'string', 'max:36', 'uuid'],
            'client_id' => ['nullable', 'integer'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.id' => ['nullable', 'string', 'size:26'],
            'items.*.receipt_date' => ['required', 'date'],
            'items.*.activity_date' => ['nullable', 'date'],
            'items.*.expense_category_id' => ['required', 'string', 'size:26', 'exists:hris.expense_categories,id'],
            'items.*.description' => ['required', 'string', 'max:2000'],
            'items.*.currency' => ['required', 'in:IDR'],
            'items.*.amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01'],
            'items.*.attachment_reference' => ['nullable', 'string', 'max:255'],
            'items.*.attachment_token' => ['nullable', 'string', 'max:31', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}(?:\.(?:pdf|jpg|jpeg|png|webp|heic|heif))?$/i'],
            'items.*.attachment_name' => ['nullable', 'string', 'max:255'],
            'items.*.attachment_slots' => ['required', 'integer', 'min:1', 'max:3'],
            'items.*.attachments' => ['nullable', 'array', 'max:3'],
            'items.*.attachments.*.id' => ['nullable', 'string', 'size:26'],
            'items.*.attachments.*.token' => ['nullable', 'string', 'max:31', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}(?:\.(?:pdf|jpg|jpeg|png|webp|heic|heif))?$/i'],
            'items.*.attachments.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.remove_attachment' => ['nullable', 'boolean'],
            'category' => ['nullable', 'string', 'max:100'],
            'purpose' => ['nullable', 'string', 'max:2000'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'in:IDR'],
            'supporting_document_id' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator): void {
            $currencies = collect($this->input('items', []))->pluck('currency')->filter()->unique();
            if ($currencies->count() > 1) $validator->errors()->add('items', 'Satu pengajuan hanya dapat menggunakan satu mata uang.');

            if ($this->input('expense_scope') === 'external_project' && ! in_array($this->input('work_reference_type'), ['project', 'opportunity', 'none'], true)) {
                $validator->errors()->add('work_reference_type', 'Pilih jenis referensi pekerjaan.');
            }
            if ($this->input('expense_scope') === 'external_project' && $this->input('work_reference_type') === 'project' && blank($this->input('project_id'))) {
                $validator->errors()->add('project_id', 'Project wajib dipilih.');
            }
            if ($this->input('expense_scope') === 'external_project' && $this->input('work_reference_type') === 'opportunity' && blank($this->input('opportunity_id'))) {
                $validator->errors()->add('opportunity_id', 'Opportunity wajib dipilih.');
            }

            $claim = $this->route('claim');
            $existingItems = $claim instanceof \App\Modules\HRIS\Domain\Models\Claim
                ? $claim->expenseItems()->orderBy('line_number')->get()
                : collect();
            $existingItemIds = $existingItems->pluck('id')->map(fn ($id): string => (string) $id)->all();
            $usedTokens = [];
            $totalAttachmentBytes = 0;
            foreach ((array) $this->input('items', []) as $index => $item) {
                $itemId = is_array($item) ? trim((string) ($item['id'] ?? '')) : '';
                if ($itemId !== '' && ! in_array($itemId, $existingItemIds, true)) {
                    $validator->errors()->add("items.{$index}.id", 'Rincian biaya tidak sesuai dengan pengajuan ini.');
                    continue;
                }
                $attachments = is_array($item) && is_array($item['attachments'] ?? null) ? $item['attachments'] : [];
                if (isset($item['attachment_token']) && filled($item['attachment_token'])) $attachments[] = ['token' => $item['attachment_token'], 'name' => $item['attachment_name'] ?? null];
                $providedIds = collect($attachments)->pluck('id')->filter()->map(fn ($id): string => (string) $id)->values();
                $allowedIds = $itemId !== ''
                    ? \App\Modules\HRIS\Domain\Models\ClaimExpenseAttachment::query()->where('claim_expense_item_id', $itemId)->where('is_active', true)->pluck('id')->map(fn ($id): string => (string) $id)
                    : collect();
                if ($providedIds->diff($allowedIds)->isNotEmpty()) {
                    $validator->errors()->add("items.{$index}.attachments", 'Bukti nota tidak sesuai dengan rincian ini.');
                    continue;
                }
                $tokens = collect($attachments)->pluck('token')->filter()->map(fn ($token): string => trim((string) $token))->values();
                if ($providedIds->count() + $tokens->count() > 3) {
                    $validator->errors()->add("items.{$index}.attachments", 'Maksimal tiga file bukti untuk setiap rincian biaya.');
                }
                $providedAttachmentCount = $providedIds->count() + $tokens->count();
                $panelCount = (int) (is_array($item) ? ($item['attachment_slots'] ?? 0) : 0);
                if ($providedAttachmentCount === 0) {
                    $validator->errors()->add("items.{$index}.attachments", 'Lampirkan minimal satu file bukti untuk setiap rincian biaya, termasuk saat menyimpan draft.');
                } elseif ($panelCount !== $providedAttachmentCount) {
                    $validator->errors()->add("items.{$index}.attachments", 'Setiap panel lampiran harus berisi satu file. Lengkapi atau hapus panel yang masih kosong.');
                }
                $disk = Storage::disk((string) config('hris.claim_attachment_disk', 's3'));
                if ($providedIds->isNotEmpty()) {
                    $storedKeys = \App\Modules\HRIS\Domain\Models\ClaimExpenseAttachment::query()->whereIn('id', $providedIds)->pluck('object_key');
                    foreach ($storedKeys as $storedKey) if ($disk->exists((string) $storedKey)) $totalAttachmentBytes += $disk->size((string) $storedKey);
                }
                foreach ($tokens as $attachmentIndex => $attachmentToken) {
                    $tokenId = preg_match('/^([0-9A-HJKMNP-TV-Z]{26})(?:\.(?:pdf|jpg|jpeg|png|webp|heic|heif))?$/i', $attachmentToken, $tokenParts) === 1
                        ? $tokenParts[1]
                        : null;
                    if (! $tokenId || ! Str::isUlid($tokenId)) {
                        $validator->errors()->add("items.{$index}.attachments.{$attachmentIndex}.token", 'Token file bukti tidak valid. Silakan pilih ulang file.');
                        continue;
                    }
                    if (isset($usedTokens[$attachmentToken])) {
                        $validator->errors()->add("items.{$index}.attachments.{$attachmentIndex}.token", 'Satu file bukti tidak dapat digunakan pada lebih dari satu rincian.');
                        continue;
                    }
                    $usedTokens[$attachmentToken] = true;
                    $temporaryPrefix = trim((string) config('hris.claim_attachment_temp_prefix', 'temp/claim-reimbursement'), '/');
                    $temporaryKey = $temporaryPrefix.'/'.(string) $this->user()->getKey().'/'.$attachmentToken;
                    if (! $disk->exists($temporaryKey)) {
                        $validator->errors()->add("items.{$index}.attachments.{$attachmentIndex}.token", 'File bukti sementara sudah kedaluwarsa. Silakan pilih ulang file.');
                    } else {
                        $totalAttachmentBytes += $disk->size($temporaryKey);
                        $temporaryThumbnailKey = $temporaryKey.'.preview.jpg';
                        if ($disk->exists($temporaryThumbnailKey)) $totalAttachmentBytes += $disk->size($temporaryThumbnailKey);
                    }
                }
            }
            if ($totalAttachmentBytes > 50 * 1024 * 1024) {
                $validator->errors()->add('items', 'Total ukuran seluruh bukti nota maksimal 50 MB per pengajuan.');
            }
        });
    }
}

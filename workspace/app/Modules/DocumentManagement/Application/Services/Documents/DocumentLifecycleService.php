<?php

namespace App\Modules\DocumentManagement\Application\Services\Documents;

use App\Modules\DocumentManagement\Domain\Models\Document;
use Illuminate\Validation\ValidationException;

class DocumentLifecycleService
{
    public function release(Document $document, int $actorId): Document
    {
        if ($document->status !== 'quarantine') {
            throw ValidationException::withMessages(['status' => 'Hanya dokumen quarantine yang dapat dirilis.']);
        }

        $before = $this->snapshot($document);
        $document->forceFill([
            'status' => 'ready',
            'released_at' => now(),
            'rejection_reason' => null,
            'rejected_at' => null,
        ])->save();

        $document->refresh();
        app(\App\Modules\Core\Application\Services\Audit\AuditLogger::class)->recordChange('document.released', $document, $before, $this->snapshot($document), $document->company_id, ['actor_id' => $actorId]);

        return $document;
    }

    public function reject(Document $document, int $actorId, string $reason): Document
    {
        $reason = trim($reason);
        if ($document->status !== 'quarantine') {
            throw ValidationException::withMessages(['status' => 'Hanya dokumen quarantine yang dapat ditolak.']);
        }
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan penolakan wajib diisi.']);
        }

        $before = $this->snapshot($document);
        $document->forceFill([
            'status' => 'rejected',
            'rejection_reason' => $reason,
            'rejected_at' => now(),
            'released_at' => null,
        ])->save();

        $document->refresh();
        app(\App\Modules\Core\Application\Services\Audit\AuditLogger::class)->recordChange('document.rejected', $document, $before, $this->snapshot($document), $document->company_id, ['actor_id' => $actorId, 'reason_length' => mb_strlen($reason)]);

        return $document;
    }

    public function setLegalHold(Document $document, int $actorId, bool $enabled): Document
    {
        $before = $this->snapshot($document);
        $document->forceFill(['legal_hold' => $enabled])->save();
        $document->refresh();
        app(\App\Modules\Core\Application\Services\Audit\AuditLogger::class)->recordChange('document.legal_hold_changed', $document, $before, $this->snapshot($document), $document->company_id, ['actor_id' => $actorId, 'enabled' => $enabled]);

        return $document;
    }

    private function snapshot(Document $document): array
    {
        return $document->only(['id', 'company_id', 'status', 'released_at', 'rejected_at', 'rejection_reason', 'legal_hold']);
    }
}

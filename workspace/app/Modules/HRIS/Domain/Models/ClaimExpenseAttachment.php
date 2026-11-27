<?php

namespace App\Modules\HRIS\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ClaimExpenseAttachment extends Model
{
    protected $connection = 'hris';
    protected $table = 'claim_expense_attachments';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = ['claim_expense_item_id', 'object_key', 'thumbnail_object_key', 'original_name', 'mime_type', 'size_bytes', 'position', 'is_active'];

    protected static function booted(): void
    {
        static::creating(function (self $attachment): void {
            $attachment->id ??= (string) Str::ulid();
        });
    }

    public function expenseItem()
    {
        return $this->belongsTo(ClaimExpenseItem::class, 'claim_expense_item_id');
    }
}

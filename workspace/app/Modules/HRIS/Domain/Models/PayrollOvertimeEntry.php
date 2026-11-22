<?php

namespace App\Modules\HRIS\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PayrollOvertimeEntry extends Model
{
    protected $connection = 'hris';
    protected $table = 'payroll_overtime_entries';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'payroll_period_id', 'overtime_request_entry_id', 'overtime_request_id', 'employee_id',
        'company_id', 'work_date', 'duration_minutes', 'recorded_by', 'recorded_at',
    ];

    protected function casts(): array
    {
        return ['work_date' => 'date', 'duration_minutes' => 'integer', 'recorded_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $entry) => $entry->id ??= (string) Str::ulid());
    }

    public function period()
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function overtimeEntry()
    {
        return $this->belongsTo(OvertimeRequestEntry::class, 'overtime_request_entry_id');
    }
}

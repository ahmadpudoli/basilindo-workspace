<?php

namespace App\Modules\HRIS\Domain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PayrollPeriod extends Model
{
    protected $connection = 'hris';
    protected $table = 'payroll_periods';
    protected $keyType = 'string';
    public $incrementing = false;

    protected $fillable = [
        'company_id', 'name', 'start_date', 'end_date', 'status',
        'created_by', 'closed_by', 'closed_at', 'reopened_by', 'reopened_at', 'reopen_reason',
    ];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date', 'closed_at' => 'datetime', 'reopened_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $period) => $period->id ??= (string) Str::ulid());
    }

    public function entries()
    {
        return $this->hasMany(PayrollOvertimeEntry::class, 'payroll_period_id')->orderBy('work_date');
    }
}

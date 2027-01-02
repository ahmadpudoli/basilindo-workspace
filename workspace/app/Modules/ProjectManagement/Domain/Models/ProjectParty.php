<?php

namespace App\Modules\ProjectManagement\Domain\Models;

use Core\Models\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectParty extends Model
{
    protected $connection = 'pm';
    protected $table = 'project_parties';
    protected $fillable = ['project_id', 'company_id', 'role', 'is_primary'];
    protected function casts(): array { return ['is_primary' => 'boolean']; }
    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
}

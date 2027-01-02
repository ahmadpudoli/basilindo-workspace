<?php

namespace App\Modules\ProjectManagement\Domain\Models;

use App\Modules\ProjectManagement\Domain\Models\Project;
use Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectNote extends Model
{
    protected $connection = 'pm';
    protected $table = 'project_notes';
    protected $fillable = ['project_id', 'created_by', 'title', 'content', 'note_date'];

    protected static function booted(): void
    {
        static::creating(function (self $note): void {
            $note->created_by ??= auth()->id();
        });
    }

    protected function casts(): array { return ['note_date' => 'date']; }

    public function project(): BelongsTo { return $this->belongsTo(Project::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}

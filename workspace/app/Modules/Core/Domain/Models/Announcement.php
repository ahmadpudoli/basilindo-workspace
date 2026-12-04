<?php

namespace App\Modules\Core\Domain\Models;

use Core\Models\User;
use App\Modules\Core\Application\Services\AnnouncementBodySanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Announcement extends Model
{
    protected $connection = 'core';

    protected $fillable = [
        'title', 'body', 'audience_type', 'audience_value', 'user_scope', 'location_scope', 'company_scope', 'priority', 'status',
        'action_label', 'action_url', 'starts_at', 'ends_at', 'author_id',
    ];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function userStates(): HasMany
    {
        return $this->hasMany(AnnouncementUserState::class);
    }

    public function targets(): HasMany
    {
        return $this->hasMany(AnnouncementTarget::class);
    }

    public function getSafeBodyAttribute(): string
    {
        return app(AnnouncementBodySanitizer::class)->sanitize((string) $this->body);
    }
}

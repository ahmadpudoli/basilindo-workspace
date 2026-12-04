<?php

namespace App\Modules\Core\Domain\Models;

use Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnnouncementUserState extends Model
{
    protected $connection = 'core';

    protected $fillable = ['announcement_id', 'user_id', 'read_at', 'dismissed_at'];

    protected function casts(): array
    {
        return ['read_at' => 'immutable_datetime', 'dismissed_at' => 'immutable_datetime'];
    }

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

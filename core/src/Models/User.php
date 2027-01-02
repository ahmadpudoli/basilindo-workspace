<?php

namespace Core\Models;

use Core\Database\Factories\UserFactory;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, HasRoles, MustVerifyEmailTrait, Notifiable, SoftDeletes;

    protected $connection = 'core';

    protected $fillable = [
        'name', 'email', 'email_verified_at', 'password', 'is_system_account', 'is_active',
    ];

    protected $hidden = ['password', 'remember_token'];

    public function setNameAttribute(?string $value): void
    {
        $this->attributes['name'] = TextNormalizer::normalizeWhitespace($value);
    }

    protected static function booted(): void
    {
        static::deleting(function (self $user): void {
            if ($user->isProtectedSystemAccount()) {
                throw new \LogicException('System account cannot be deleted.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_system_account' => 'boolean',
            'is_active' => 'boolean',
            'email_notifications_enabled' => 'boolean',
            'email_notification_preferences' => 'array',
        ];
    }

    protected static function newFactory(): UserFactory
    {
        return UserFactory::new();
    }

    public function isProtectedSystemAccount(): bool
    {
        return (bool) $this->is_system_account
            || strtolower((string) $this->email) === 'admin@example.com'
            || $this->hasRole('super_admin');
    }

    public function projects(): BelongsToMany
    {
        return $this->belongsToMany(config('core.models.project', Project::class), 'project_members')->withTimestamps();
    }

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class)->withPivot('scope_role')->withTimestamps();
    }

    public function externalIdentities(): HasMany
    {
        return $this->hasMany(ExternalIdentity::class);
    }

    public function applicationAccess(): HasMany
    {
        return $this->hasMany(ApplicationAccess::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(config('core.models.ticket'));
    }

    public function assignedTickets(): BelongsToMany
    {
        return $this->belongsToMany(config('core.models.ticket'), 'ticket_users');
    }

    public function createdTickets(): HasMany
    {
        return $this->hasMany(config('core.models.ticket'), 'created_by');
    }

    public function isAssignedToTicket(object $ticket): bool
    {
        return $this->assignedTickets()->where('ticket_id', $ticket->getKey())->exists();
    }

    public function assignToTicket(object $ticket): void
    {
        $this->assignedTickets()->syncWithoutDetaching($ticket->getKey());
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(config('core.models.notification'))->orderByDesc('created_at');
    }

    public function unreadNotifications(): HasMany
    {
        return $this->hasMany(config('core.models.notification'))
            ->unread()
            ->orderByDesc('created_at');
    }

    public function getUnreadNotificationsCountAttribute(): int
    {
        return $this->unreadNotifications()->count();
    }

}

<?php

namespace App\Modules\Core\Infrastructure;

use App\Modules\Core\Application\Services\PasswordInput;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

class EmailBoundUserProvider extends EloquentUserProvider
{
    public function validateCredentials(Authenticatable $user, array $credentials)
    {
        if (! $user->is_active) {
            return false;
        }

        $plain = (string) ($credentials['password'] ?? '');
        return $plain !== '' && $this->hasher->check(
            PasswordInput::combine((string) $user->getEmailForPasswordReset(), $plain),
            $user->getAuthPassword(),
        );
    }
}

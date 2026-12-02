<?php

namespace App\Modules\Core\Application\Services;

final class PasswordInput
{
    public static function combine(string $email, string $password): string
    {
        return mb_strtolower(trim($email)).'_'.$password;
    }
}

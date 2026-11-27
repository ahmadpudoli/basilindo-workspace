<?php

namespace App\Modules\Core\Application\Services;

use Core\Models\Setting;

class WorkspaceBranding
{
    private ?string $resolvedName = null;

    private bool $logoPathResolved = false;

    private ?string $resolvedLogoPath = null;

    public function name(): string
    {
        return $this->resolvedName ??= (string) Setting::getUserValue('workspace.branding.name', 'Basilindo', 0);
    }

    public function fullName(): string
    {
        return $this->name().' Workspace';
    }

    public function logoUrl(): string
    {
        if (! $this->logoPathResolved) {
            $path = Setting::getUserValue('workspace.branding.logo_path', null, 0);
            $this->resolvedLogoPath = is_string($path) ? $path : null;
            $this->logoPathResolved = true;
        }

        return filled($this->resolvedLogoPath)
            ? route('workspace.branding.logo', ['v' => substr(sha1($this->resolvedLogoPath), 0, 10)])
            : asset('images/logo-basilindo.png');
    }
}

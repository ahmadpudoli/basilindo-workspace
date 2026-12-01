<?php

namespace App\Modules\Core\Application\Services\Audit;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AuditMutationMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(AuditLogger::REQUEST_EVENT_COUNT, 0);
        $eventsBefore = 0;
        $response = $next($request);
        $currentRouteName = $request->route()?->getName() ?? '';

        if (! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || str_starts_with($currentRouteName, 'livewire.')
            || $response->getStatusCode() < 200
            || $response->getStatusCode() >= 400
            || session()->has('errors')
            || session()->has('error')
            || (int) $request->attributes->get(AuditLogger::REQUEST_EVENT_COUNT, 0) > $eventsBefore) {
            return $response;
        }

        $route = $request->route();
        $routeName = $currentRouteName ?: Str::limit($request->path(), 180, '');
        $routeParameters = [];
        $subject = null;

        foreach ($route?->parameters() ?? [] as $name => $value) {
            if ($value instanceof Model) {
                $subject ??= $value;
                $routeParameters[$name] = ['type' => $value->getMorphClass(), 'id' => (string) $value->getKey()];
            } elseif (is_scalar($value) && ! preg_match('/token|secret|password|key/i', (string) $name)) {
                $routeParameters[$name] = Str::limit((string) $value, 120, '');
            }
        }

        $module = match (true) {
            str_contains($routeName, '.hris.') || str_starts_with($routeName, 'workspace.hris') => 'hris',
            str_contains($routeName, '.documents.') || str_starts_with($routeName, 'workspace.documents') => 'documents',
            str_starts_with($routeName, 'workspace.crm') => 'crm',
            str_starts_with($routeName, 'workspace.company') => 'company',
            str_starts_with($routeName, 'workspace.pm') => 'project_management',
            str_starts_with($routeName, 'workspace.core') || str_starts_with($routeName, 'workspace.settings') => 'core',
            str_starts_with($routeName, 'workspace.notifications') || str_starts_with($routeName, 'workspace.push') => 'notifications',
            default => 'workspace',
        };

        app(AuditLogger::class)->record($module.'.action_completed', $subject, metadata: [
            'route_name' => $routeName,
            'route_parameters' => $routeParameters,
            'response_status' => $response->getStatusCode(),
        ]);

        return $response;
    }
}

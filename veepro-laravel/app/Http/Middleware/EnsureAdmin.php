<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (!$user || !$user->roles()->whereIn('name', ['ADMIN', 'SUPER_ADMIN'])->exists()) {
            abort(403, 'Administrator access required.');
        }

        $roles = $user->roles()->with('permissions')->get();
        if ($roles->contains(fn ($role) => Str::upper((string) $role->name) === 'SUPER_ADMIN')) {
            return $next($request);
        }

        $resource = $this->resourceFor($request);
        $operation = strtoupper($request->method()) === 'GET' ? 'read' : 'write';
        $required = $resource.'.'.$operation;
        $granted = $roles->flatMap(fn ($role) => $role->permissions->pluck('name'))
            ->contains(fn ($permission) => $permission === $required || $permission === 'admin.manage');

        if (!$granted) {
            abort(403, 'Missing permission: '.$required);
        }

        return $next($request);
    }

    private function resourceFor(Request $request): string
    {
        $module = (string) ($request->route('module') ?? '');
        if ($module !== '') {
            return $this->normalizeResource($module);
        }

        $path = trim((string) parse_url($request->path(), PHP_URL_PATH), '/');
        $parts = explode('/', $path);
        if (($parts[0] ?? '') === 'api') array_shift($parts);
        if (isset($parts[0]) && preg_match('/^v\d+$/', $parts[0])) array_shift($parts);
        if (($parts[0] ?? '') === 'admin') array_shift($parts);
        if (($parts[0] ?? '') === 'module') array_shift($parts);

        return $this->normalizeResource((string) ($parts[0] ?? 'dashboard'));
    }

    private function normalizeResource(string $resource): string
    {
        return match ($resource) {
            'proxy-servers' => 'servers',
            'support-tickets' => 'support',
            'email-templates' => 'email_templates',
            'email', 'email-smtp', 'integrations' => 'settings',
            'admin-users' => 'admin_users',
            'roles-permissions' => 'roles',
            'database-infrastructure' => 'infrastructure',
            'backups-restore' => 'backups',
            'user-feedback' => 'feedback',
            default => str_replace('-', '_', $resource),
        };
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessLog extends Model
{
    protected $fillable = [
        'user_id', 'method', 'route_name', 'route_params', 'url', 'ip_address', 'user_agent', 'status_code', 'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'status_code' => 'integer',
            'duration_ms' => 'integer',
            'route_params' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** One row for a login / logout event (route_name says which, status_code 200 / 401 / 403 / 429). */
    public static function record(\Illuminate\Http\Request $request, string $event, int $status, ?int $userId = null): void
    {
        static::create(self::baseRow($request) + [
            'user_id' => $userId,
            'route_name' => $event,
            'status_code' => $status,
        ]);
    }

    /** One row for a finished request (written by the LogAccess middleware after the response). */
    public static function recordRequest(\Illuminate\Http\Request $request, int $status, ?int $userId, ?int $durationMs): void
    {
        $route = $request->route();
        $params = $route ? array_map(
            fn ($v) => is_scalar($v) ? $v : (is_object($v) && method_exists($v, 'getRouteKey') ? $v->getRouteKey() : null),
            $route->parameters()
        ) : [];

        static::create(self::baseRow($request) + [
            'user_id' => $userId,
            'route_name' => $route?->getName(),
            'route_params' => $params ?: null,
            'status_code' => $status,
            'duration_ms' => $durationMs,
        ]);
    }

    /** Delete rows older than $days. Returns how many. */
    public static function prune(int $days): int
    {
        return static::where('created_at', '<', now()->subDays($days))->delete();
    }

    /** Never the request body (passwords); the URL includes the query string. */
    private static function baseRow(\Illuminate\Http\Request $request): array
    {
        return [
            'method' => $request->method(),
            'url' => mb_substr($request->fullUrl(), 0, 2000),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ];
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use App\Support\AppContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Writes access_logs rows after the response has been sent (terminate), only for
 * requests worth keeping:
 *   - opening a tracking and downloading attachments
 *   - every write (POST / PUT / PATCH / DELETE)
 *   - every 403 and 404 (someone probing for data they can't see), plus 419 / 429
 * Skipped: the bell poll, image thumbnails (preview), and login / logout (AuthController
 * writes its own rows).
 *
 * Registered as global middleware (bootstrap/app.php), so 404s for unknown URLs are logged too.
 */
class LogAccess
{
    /** GET routes that are always logged. */
    private const LOGGED_ROUTES = ['tracking.show', 'tracking.attachment'];

    /** Never logged here. */
    private const SKIPPED_ROUTES = ['notifications.poll', 'login', 'login.attempt', 'logout',
        // thumbnails load with every page view; the download route (logged) is the one that matters
        'tracking.attachment.preview'];

    /** Always logged, whatever the route. */
    private const LOGGED_STATUSES = [403, 404, 419, 429];

    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            $routeName = $request->route()?->getName();
            if (in_array($routeName, self::SKIPPED_ROUTES, true)) {
                return;
            }

            $status = $response->getStatusCode();
            $isWrite = ! in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true);

            if (! $isWrite && ! in_array($routeName, self::LOGGED_ROUTES, true)
                && ! in_array($status, self::LOGGED_STATUSES, true)) {
                return;
            }

            AccessLog::recordRequest($request, $status, $this->userId(), $this->durationMs());
        } catch (\Throwable $e) {
            // The user already has their page; never let logging cause trouble
            Log::warning('Access log write failed', ['error' => $e->getMessage()]);
        }
    }

    /** Logged-in user, or the local dev user (AppContext). Null for anonymous requests. */
    private function userId(): ?int
    {
        if ($id = Auth::id()) {
            return (int) $id;
        }

        return app()->bound(AppContext::class) ? app(AppContext::class)->user()?->id : null;
    }

    private function durationMs(): ?int
    {
        return defined('LARAVEL_START') ? (int) round((microtime(true) - LARAVEL_START) * 1000) : null;
    }
}

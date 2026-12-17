<?php

namespace App\Http\Middleware;

use App\Support\AppContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a logged-in, active user who belongs to at least one company,
 * and shares the header/sidebar data with every view.
 */
class EnsureUserContext
{
    public function __construct(private AppContext $context)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->context->check()) {
            return redirect()->route('login');
        }

        view()->share($this->context->layoutData());

        return $next($request);
    }
}

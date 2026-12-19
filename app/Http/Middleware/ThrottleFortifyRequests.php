<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

final class ThrottleFortifyRequests
{
    public function __construct(
        private readonly ThrottleRequests $throttleRequests,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $limiter = match ($request->route()?->getName()) {
            'register.store' => 'register',
            'password.email', 'password.update' => 'password-reset',
            default => null,
        };

        $nextWithGlobalLimit = fn (Request $request): Response => $this->throttleRequests->handle($request, $next, 'global');

        if ($limiter === null) {
            return $nextWithGlobalLimit($request);
        }

        return $this->throttleRequests->handle($request, $nextWithGlobalLimit, $limiter);
    }
}

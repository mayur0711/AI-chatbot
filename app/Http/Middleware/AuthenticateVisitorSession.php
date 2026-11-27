<?php

namespace App\Http\Middleware;

use App\Services\Chat\VisitorSessionService;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateVisitorSession
{
    public function __construct(
        private readonly VisitorSessionService $sessions,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->header('X-Visitor-Token')
            ?? $request->bearerToken()
            ?? (string) $request->input('visitor_token', '');

        if (trim($token) === '') {
            return ApiResponse::error('missing_visitor_token', 'Visitor session token is required.', 401);
        }

        $visitor = $this->sessions->resolve($token);
        if (! $visitor) {
            return ApiResponse::error('invalid_or_expired_session', 'Your chat session has expired or is invalid. Please start a new session.', 401);
        }

        $request->attributes->set('visitor', $visitor);

        return $next($request);
    }
}

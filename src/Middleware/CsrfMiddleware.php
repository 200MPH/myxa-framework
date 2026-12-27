<?php

declare(strict_types=1);

namespace Myxa\Middleware;

use Closure;
use Myxa\Http\Request;
use Myxa\Http\Response;
use Myxa\Routing\RouteDefinition;

final class CsrfMiddleware implements MiddlewareInterface
{
    public const string HEADER = 'X-CSRF-Token';
    public const string FIELD = '_csrf';

    public function __construct(private readonly CsrfTokenProviderInterface $tokens)
    {
    }

    public function handle(Request $request, Closure $next, RouteDefinition $route): mixed
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next();
        }

        $submitted = $request->header(self::HEADER) ?? $request->post(self::FIELD);
        if (is_string($submitted) && $submitted !== '') {
            $expected = $this->tokens->expectedToken($request);
            if ($expected !== null && $expected !== '' && hash_equals($expected, $submitted)) {
                return $next();
            }
        }

        $response = new Response();
        $message = 'Invalid CSRF token.';

        if ($request->expectsJson()) {
            return $response->json([
                'error' => ['type' => 'invalid_csrf_token', 'message' => $message, 'status' => 403],
            ], 403);
        }

        return $response->text($message, 403);
    }
}

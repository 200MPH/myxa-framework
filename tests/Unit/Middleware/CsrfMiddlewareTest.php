<?php

declare(strict_types=1);

namespace Test\Unit\Middleware;

use Myxa\Http\Request;
use Myxa\Http\Response;
use Myxa\Middleware\CsrfMiddleware;
use Myxa\Middleware\CsrfTokenProviderInterface;
use Myxa\Routing\RouteDefinition;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CsrfMiddleware::class)]
final class CsrfMiddlewareTest extends TestCase
{
    public function testSafeMethodsPassWithoutResolvingTheSession(): void
    {
        $provider = $this->createMock(CsrfTokenProviderInterface::class);
        $provider->expects(self::never())->method('expectedToken');
        $middleware = new CsrfMiddleware($provider);
        $next = static fn (): string => 'ok';
        $route = new RouteDefinition(['GET', 'HEAD', 'OPTIONS'], '/', $next);

        foreach (['GET', 'HEAD', 'OPTIONS'] as $method) {
            $request = new Request(server: ['REQUEST_METHOD' => $method]);
            self::assertSame('ok', $middleware->handle($request, $next, $route));
        }
    }

    public function testUnsafeMethodsRequireTheTokenInTheHeaderOrPostBody(): void
    {
        $provider = $this->createStub(CsrfTokenProviderInterface::class);
        $provider->method('expectedToken')->willReturn('valid-token');
        $middleware = new CsrfMiddleware($provider);
        $next = static fn (): string => 'ok';
        $route = new RouteDefinition(['POST', 'DELETE', 'PATCH'], '/', $next);

        $form = new Request(post: ['_csrf' => 'valid-token'], server: ['REQUEST_METHOD' => 'POST']);
        $header = new Request(server: ['REQUEST_METHOD' => 'DELETE', 'HTTP_X_CSRF_TOKEN' => 'valid-token']);
        self::assertSame('ok', $middleware->handle($form, $next, $route));
        self::assertSame('ok', $middleware->handle($header, $next, $route));

        $server = ['REQUEST_METHOD' => 'PATCH', 'HTTP_ACCEPT' => 'application/json'];
        $invalid = [
            new Request(server: $server),
            new Request(query: ['_csrf' => 'valid-token'], server: $server),
            new Request(post: ['_csrf' => ['valid-token']], server: $server),
            new Request(server: $server + ['HTTP_X_CSRF_TOKEN' => 'wrong-token']),
        ];

        foreach ($invalid as $request) {
            $response = $middleware->handle($request, $next, $route);
            self::assertInstanceOf(Response::class, $response);
            self::assertSame(403, $response->statusCode());
            self::assertStringContainsString('invalid_csrf_token', $response->content());
        }
    }

    public function testAnUnresolvedSessionCannotValidateAToken(): void
    {
        $provider = $this->createStub(CsrfTokenProviderInterface::class);
        $provider->method('expectedToken')->willReturn(null);
        $middleware = new CsrfMiddleware($provider);
        $next = static fn (): string => 'ok';
        $route = new RouteDefinition(['POST'], '/', $next);
        $request = new Request(post: ['_csrf' => 'stale-token'], server: ['REQUEST_METHOD' => 'POST']);

        $response = $middleware->handle($request, $next, $route);

        self::assertInstanceOf(Response::class, $response);
        self::assertSame(403, $response->statusCode());
    }
}

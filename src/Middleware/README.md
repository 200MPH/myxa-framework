# Middleware

Middleware wraps route dispatch with reusable request logic.

Built-in examples include:

- `AuthMiddleware`
- `CsrfMiddleware`
- `RateLimitMiddleware`
- `RequestLoggingMiddleware`

## Route Usage

```php
use Myxa\Support\Facades\Route;
use Myxa\Middleware\AuthMiddleware;

Route::get('/dashboard', [DashboardController::class, 'show'])
    ->middleware(AuthMiddleware::using('web'));
```

## Group Usage

```php
Route::middleware([
    \Myxa\Middleware\RequestLoggingMiddleware::class,
], static function (): void {
    Route::get('/reports', [ReportController::class, 'index']);
});
```

## Notes

- middleware receives `Request`, `Closure $next`, and `RouteDefinition`
- middleware can be registered as classes or configured helper instances
- routing composes middleware around the final route handler

## CSRF Protection

Bind `Myxa\Middleware\CsrfTokenProviderInterface` in the container to an implementation
that returns the expected token for the current valid session. Return `null` when the request
has no valid session or its session has no token. The application issues the token and passes
it to the browser. The provider should look up session state without issuing a new token.

Apply `Myxa\Middleware\CsrfMiddleware::class` to browser routes using `Route::middleware()`.
It passes `GET`, `HEAD`, and `OPTIONS` through. Other methods must supply a valid token in
the `X-CSRF-Token` header or the `_csrf` form field. The header takes precedence when present.
Missing or invalid tokens receive a `403` response before the route handler runs.

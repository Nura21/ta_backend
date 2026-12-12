<?php

use App\Enums\ApiCode;
use App\Exceptions\ResourceInUseException;
use App\Http\Middleware\ApiHeaders;
use App\Http\Middleware\EnsureTokenNotRevoked;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request): ?string => null);

        $middleware->prependToGroup('api', [
            ApiHeaders::class,
        ]);

        $middleware->alias([
            'token.not_revoked' => EnsureTokenNotRevoked::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([
            ResourceInUseException::class,
        ]);

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $isApiRequest = fn (Request $request): bool => $request->is('api/*') || $request->expectsJson();

        $renderError = fn (ApiCode $code, ?string $message = null, mixed $errors = null) => response()->json(
            array_filter([
                'success' => false,
                'code' => $code->value,
                'message' => $message ?? $code->message(),
                'errors' => $errors,
            ], fn (mixed $value): bool => $value !== null),
            $code->httpStatus()
        );

        $exceptions->render(function (ValidationException $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::VALIDATION_ERROR, ApiCode::VALIDATION_ERROR->message(), $e->errors());
        });

        $exceptions->render(function (ResourceInUseException $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::RESOURCE_IN_USE, $e->getMessage());
        });

        $exceptions->render(function (AuthenticationException|JWTException $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::UNAUTHENTICATED);
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::FORBIDDEN);
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::NOT_FOUND);
        });

        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::NOT_FOUND, 'HTTP method not allowed for this endpoint.');
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($isApiRequest, $renderError) {
            if (! $isApiRequest($request)) {
                return null;
            }

            return $renderError(ApiCode::INTERNAL_ERROR);
        });
    })->create();

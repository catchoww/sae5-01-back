<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;

/**
 * POST /api/login once the attempts are used up: 429 and a sentence the app can show as is,
 * instead of the 401 that would read as a wrong password. Every other failure stays Lexik's.
 */
final readonly class ApiLoginFailureHandler implements AuthenticationFailureHandlerInterface
{
    public function __construct(
        #[Autowire(service: 'lexik_jwt_authentication.handler.authentication_failure')]
        private AuthenticationFailureHandlerInterface $lexik,
    ) {
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        if (!$exception instanceof TooManyLoginAttemptsAuthenticationException) {
            return $this->lexik->onAuthenticationFailure($request, $exception);
        }

        return new JsonResponse(
            ['code' => Response::HTTP_TOO_MANY_REQUESTS, 'message' => TooManyAttemptsMessage::for($exception)],
            Response::HTTP_TOO_MANY_REQUESTS,
        );
    }
}

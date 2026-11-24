<?php

declare(strict_types=1);

namespace App\EventListener;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

/**
 * A designer who opens another team's hunt or account, or one that does not exist, gets the same
 * refusal page inside the back office frame: it must not tell the two apart. The accounts get their
 * own wording, the one about hunts makes no sense there. Twig's error templates would only show
 * with debug off, so this listener answers in every environment.
 *
 * Runs after the security listener (priority 1), which turns a denied access into a 403, and
 * before the kernel's error renderer (priority -128). The API and the visitors without a team keep
 * Symfony's own handling.
 */
#[AsEventListener(event: KernelEvents::EXCEPTION, priority: -64)]
final readonly class BackOfficeRefusalListener
{
    public function __construct(
        private Security $security,
        private Environment $twig,
    ) {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof HttpExceptionInterface || !\in_array($exception->getStatusCode(), [Response::HTTP_FORBIDDEN, Response::HTTP_NOT_FOUND], true)) {
            return;
        }

        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/creator/') || !$this->security->isGranted('ROLE_CREATOR')) {
            return;
        }

        $event->setResponse(new Response(
            $this->twig->render('creator/refused.html.twig', [
                'about_accounts' => str_starts_with($path, '/creator/users'),
            ]),
            $exception->getStatusCode(),
        ));
    }
}

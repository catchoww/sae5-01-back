<?php

namespace App\Controller;

use App\Security\TooManyAttemptsMessage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\InvalidCsrfTokenException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class SecurityController extends AbstractController
{
    #[Route(path: '/creator/login', name: 'creator_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        if (null !== $this->getUser()) {
            return $this->redirectToRoute('creator_home');
        }

        $error = $authenticationUtils->getLastAuthenticationError();

        return $this->render('security/login.html.twig', [
            'last_username' => $authenticationUtils->getLastUsername(),
            'error' => match (true) {
                null === $error => null,
                $error instanceof InvalidCsrfTokenException => 'Le formulaire a expiré. Recharge la page et réessaie.',
                $error instanceof TooManyLoginAttemptsAuthenticationException => TooManyAttemptsMessage::for($error),
                default => 'Adresse ou mot de passe incorrect.',
            },
        ]);
    }

    #[Route(path: '/creator/logout', name: 'creator_logout')]
    public function logout(): void
    {
        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HomeController extends AbstractController
{
    /**
     * Where a creator lands after signing in: their hunts, or team creation if they have no team yet.
     */
    #[Route('/creator', name: 'creator_home', methods: ['GET'])]
    public function __invoke(#[CurrentUser] User $user): RedirectResponse
    {
        if ($user->getTeams()->isEmpty()) {
            return $this->redirectToRoute('creator_team_new');
        }

        return $this->redirectToRoute('creator_hunt_index');
    }
}

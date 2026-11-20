<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\User;
use App\Repository\TreasureHuntRepository;
use App\Service\TeamActivity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class HomeController extends AbstractController
{
    private const int HUNTS_SHOWN = 5;

    /**
     * Where a creator lands after signing in: the dashboard of their teams' hunts, or team
     * creation if they have no team yet.
     *
     * The trailing slash matters: public/creator/ exists (uploads, compiled assets), so Apache
     * answers /creator with a redirect to /creator/. Without the slash, Symfony would send it back.
     */
    #[Route('/creator/', name: 'creator_home', methods: ['GET'])]
    public function __invoke(#[CurrentUser] User $user, TeamActivity $teamActivity, TreasureHuntRepository $treasureHuntRepository): Response
    {
        if ($user->getTeams()->isEmpty()) {
            return $this->redirectToRoute('creator_team_new');
        }

        return $this->render('creator/dashboard.html.twig', [
            'counts' => $teamActivity->counts($user),
            'hunts' => \array_slice($treasureHuntRepository->findForMemberWithCounts($user), 0, self::HUNTS_SHOWN),
            'events' => $teamActivity->latestEvents($user),
        ]);
    }
}

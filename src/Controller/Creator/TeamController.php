<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\Team;
use App\Entity\User;
use App\Form\TeamType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

#[Route('/creator/teams')]
final class TeamController extends AbstractController
{
    #[Route('', name: 'creator_team_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('creator/team/index.html.twig');
    }

    #[Route('/new', name: 'creator_team_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] User $user, EntityManagerInterface $entityManager, Security $security): Response
    {
        $team = new Team();
        $form = $this->createForm(TeamType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $team->setLeader($user);
            $entityManager->persist($team);
            $entityManager->flush();

            // the session token still holds the roles from sign-in: without a new one, the next request signs the user out
            $security->login($user);

            $this->addFlash('success', 'Équipe créée.');

            return $this->redirectToRoute('creator_hunt_index');
        }

        return $this->render('creator/team/new.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/{id}/leave', name: 'creator_team_leave', methods: ['POST'])]
    #[IsCsrfTokenValid('leave-team')]
    public function leave(Team $team, #[CurrentUser] User $user, EntityManagerInterface $entityManager, Security $security): RedirectResponse
    {
        if (!$team->isMember($user)) {
            throw $this->createNotFoundException();
        }

        if ($team->isLeader($user)) {
            $this->addFlash('error', "Transfère d'abord la direction de l'équipe à un autre membre.");

            return $this->redirectToRoute('creator_team_index');
        }

        $team->removeMember($user);
        $entityManager->flush();
        $security->login($user);

        $this->addFlash('success', "Tu as quitté l'équipe {$team->getName()}.");

        return $this->redirectToRoute($user->getTeams()->isEmpty() ? 'creator_team_new' : 'creator_team_index');
    }
}

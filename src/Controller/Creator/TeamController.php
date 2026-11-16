<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\Team;
use App\Entity\User;
use App\Form\TeamType;
use App\Security\Voter\TeamVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creator/teams', requirements: ['id' => '\d+'])]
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

    #[Route('/{id}', name: 'creator_team_show', methods: ['GET'])]
    #[IsGranted(TeamVoter::VIEW, 'team')]
    public function show(Team $team): Response
    {
        return $this->render('creator/team/show.html.twig', [
            'team' => $team,
        ]);
    }

    #[Route('/{id}/edit', name: 'creator_team_edit', methods: ['GET', 'POST'])]
    #[IsGranted(TeamVoter::MANAGE, 'team')]
    public function edit(Request $request, Team $team, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TeamType::class, $team);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Équipe renommée.');

            return $this->redirectToRoute('creator_team_show', ['id' => $team->getId()]);
        }

        return $this->render('creator/team/edit.html.twig', [
            'team' => $team,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/leave', name: 'creator_team_leave', methods: ['POST'])]
    #[IsGranted(TeamVoter::VIEW, 'team')]
    #[IsCsrfTokenValid('leave-team')]
    public function leave(Team $team, #[CurrentUser] User $user, EntityManagerInterface $entityManager, Security $security): RedirectResponse
    {
        if ($team->isLeader($user)) {
            $this->addFlash('error', "Transfère d'abord la direction de l'équipe à un autre membre.");

            return $this->redirectToRoute('creator_team_show', ['id' => $team->getId()]);
        }

        $team->removeMember($user);
        $entityManager->flush();
        $security->login($user);

        $this->addFlash('success', "Tu as quitté l'équipe {$team->getName()}.");

        return $this->redirectToRoute($user->getTeams()->isEmpty() ? 'creator_team_new' : 'creator_team_index');
    }

    #[Route('/{id}/delete', name: 'creator_team_delete', methods: ['POST'])]
    #[IsGranted(TeamVoter::MANAGE, 'team')]
    #[IsCsrfTokenValid('delete-team')]
    public function delete(Team $team, #[CurrentUser] User $user, EntityManagerInterface $entityManager, Security $security): RedirectResponse
    {
        if (!$team->getTreasureHunts()->isEmpty()) {
            $this->addFlash('error', "L'équipe a encore des chasses, elle ne peut pas être supprimée.");

            return $this->redirectToRoute('creator_team_show', ['id' => $team->getId()]);
        }

        $entityManager->remove($team);
        $entityManager->flush();

        // Doctrine leaves the deleted team in the user's teams, and the new token reads its roles from them
        $user->removeTeam($team);
        $security->login($user);

        $this->addFlash('success', "L'équipe {$team->getName()} est supprimée.");

        return $this->redirectToRoute($user->getTeams()->isEmpty() ? 'creator_team_new' : 'creator_team_index');
    }
}

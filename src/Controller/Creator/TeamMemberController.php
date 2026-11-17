<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\Team;
use App\Entity\User;
use App\Form\TeamMemberType;
use App\Repository\UserRepository;
use App\Security\Voter\TeamVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creator/teams/{id}/members', requirements: ['id' => '\d+', 'userId' => '\d+'])]
#[IsGranted(TeamVoter::MANAGE, 'team')]
final class TeamMemberController extends AbstractController
{
    #[Route('/new', name: 'creator_team_member_new', methods: ['GET', 'POST'])]
    public function new(Request $request, Team $team, UserRepository $userRepository, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(TeamMemberType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = $form->get('email');
            $member = $userRepository->findOneBy(['email' => $email->getData()]);

            if (null === $member) {
                $email->addError(new FormError('Aucun compte ne correspond à cette adresse.'));
            } elseif ($team->isMember($member)) {
                $email->addError(new FormError("{$member->getFirstName()} fait déjà partie de l'équipe."));
            } else {
                $team->addMember($member);
                $entityManager->flush();
                $this->addFlash('success', "{$member->getFirstName()} fait maintenant partie de l'équipe.");

                return $this->redirectToRoute('creator_team_show', ['id' => $team->getId()]);
            }
        }

        return $this->render('creator/team_member/new.html.twig', [
            'team' => $team,
            'form' => $form,
        ]);
    }

    #[Route('/{userId}/remove', name: 'creator_team_member_remove', methods: ['POST'])]
    #[IsCsrfTokenValid('remove-team-member')]
    public function remove(
        #[MapEntity(id: 'id')] Team $team,
        #[MapEntity(id: 'userId')] User $member,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        // the leader only goes by handing the team over
        if (!$team->isMember($member) || $team->isLeader($member)) {
            throw $this->createNotFoundException();
        }

        $team->removeMember($member);
        $entityManager->flush();
        $this->addFlash('success', "{$member->getFirstName()} ne fait plus partie de l'équipe.");

        return $this->redirectToRoute('creator_team_show', ['id' => $team->getId()]);
    }

    /**
     * Hands the team over to another member: the former leader stays in the team.
     */
    #[Route('/{userId}/promote', name: 'creator_team_member_promote', methods: ['POST'])]
    #[IsCsrfTokenValid('promote-team-member')]
    public function promote(
        #[MapEntity(id: 'id')] Team $team,
        #[MapEntity(id: 'userId')] User $member,
        EntityManagerInterface $entityManager,
    ): RedirectResponse {
        if (!$team->isMember($member)) {
            throw $this->createNotFoundException();
        }

        $team->setLeader($member);
        $entityManager->flush();
        $this->addFlash('success', "{$member->getFirstName()} dirige maintenant l'équipe.");

        return $this->redirectToRoute('creator_team_show', ['id' => $team->getId()]);
    }
}

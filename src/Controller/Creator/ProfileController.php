<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\User;
use App\Form\ChangePasswordType;
use App\Form\ProfileType;
use App\Repository\ParticipationRepository;
use App\Repository\TreasureHuntRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/creator/profile')]
final class ProfileController extends AbstractController
{
    #[Route('', name: 'creator_profile', methods: ['GET', 'POST'])]
    public function show(
        Request $request,
        #[CurrentUser] User $user,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        Security $security,
        TreasureHuntRepository $treasureHuntRepository,
        ParticipationRepository $participationRepository,
    ): Response {
        $profileForm = $this->createForm(ProfileType::class, $user);
        $profileForm->handleRequest($request);

        if ($profileForm->isSubmitted() && $profileForm->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Profil enregistré.');

            return $this->redirectToRoute('creator_profile');
        }

        $passwordForm = $this->createForm(ChangePasswordType::class);
        $passwordForm->handleRequest($request);

        if ($passwordForm->isSubmitted() && $passwordForm->isValid()) {
            /** @var string $newPassword */
            $newPassword = $passwordForm->get('newPassword')->getData();
            $user->setPassword($passwordHasher->hashPassword($user, $newPassword));
            $entityManager->flush();

            // the session token still holds the old hash: without a new one, the next request signs the user out
            $security->login($user);
            $this->addFlash('success', 'Mot de passe changé.');

            return $this->redirectToRoute('creator_profile');
        }

        return $this->render('creator/profile/show.html.twig', [
            'profileForm' => $profileForm,
            'passwordForm' => $passwordForm,
            'huntsCreated' => $treasureHuntRepository->count(['creator' => $user]),
            'playersWelcomed' => $participationRepository->countPlayersOfHuntsCreatedBy($user),
            'huntsPlayed' => $participationRepository->count(['participant' => $user]),
            'sealsWon' => $participationRepository->countFinishedBy($user),
        ]);
    }
}

<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\Team;
use App\Entity\User;
use App\Form\AccountType;
use App\Form\NewAccountType;
use App\Repository\UserRepository;
use App\Security\Voter\UserVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creator/users')]
final class UserController extends AbstractController
{
    #[Route('', name: 'creator_user_index', methods: ['GET'])]
    #[IsGranted(UserVoter::LIST)]
    public function index(Request $request, #[CurrentUser] User $user, UserRepository $userRepository): Response
    {
        $search = trim($request->query->getString('q'));

        return $this->render('creator/user/index.html.twig', [
            'rows' => $userRepository->findAccountsSharingATeamWith($user, $search),
            'search' => $search,
        ]);
    }

    #[Route('/new', name: 'creator_user_new', methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::CREATE)]
    public function new(Request $request, #[CurrentUser] User $user, EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher): Response
    {
        $account = new User();
        $form = $this->createForm(NewAccountType::class, $account, ['leader' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $password */
            $password = $form->get('temporaryPassword')->getData();
            /** @var Team $team */
            $team = $form->get('team')->getData();

            $account->setPassword($passwordHasher->hashPassword($account, $password));
            $team->addMember($account);
            $entityManager->persist($account);
            $entityManager->flush();
            $this->addFlash('success', \sprintf('Le compte de %s est créé dans « %s ». Transmets-lui son mot de passe temporaire.', $account->getFirstName(), $team->getName()));

            return $this->redirectToRoute('creator_user_index');
        }

        return $this->render('creator/user/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'creator_user_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(UserVoter::EDIT, 'account')]
    public function edit(Request $request, User $account, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(AccountType::class, $account);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Compte enregistré.');

            return $this->redirectToRoute('creator_user_index');
        }

        return $this->render('creator/user/edit.html.twig', ['account' => $account, 'form' => $form]);
    }
}

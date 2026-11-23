<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\TreasureHuntStatus;
use App\Form\TreasureHuntType;
use App\Repository\ParticipationRepository;
use App\Repository\TreasureHuntRepository;
use App\Security\Voter\TreasureHuntVoter;
use App\Service\HuntEmblemUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creator/hunts')]
final class HuntController extends AbstractController
{
    #[Route('', name: 'creator_hunt_index', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] User $user, TreasureHuntRepository $treasureHuntRepository): Response
    {
        $search = trim($request->query->getString('q'));

        return $this->render('creator/hunt/index.html.twig', [
            'rows' => $treasureHuntRepository->findForMemberWithCounts($user, $search),
            'search' => $search,
            'single_team' => 1 === $user->getTeams()->count(),
        ]);
    }

    #[Route('/new', name: 'creator_hunt_new', methods: ['GET', 'POST'])]
    public function new(Request $request, #[CurrentUser] User $user, EntityManagerInterface $entityManager, HuntEmblemUploader $emblemUploader): Response
    {
        // Since the sign-up sends to team creation, a user without a team only lands here by URL.
        if ($user->getTeams()->isEmpty()) {
            $this->addFlash('error', 'Crée d’abord ton équipe : une chasse appartient toujours à une équipe.');

            return $this->redirectToRoute('creator_team_new');
        }

        $hunt = new TreasureHunt()
            ->setStatus(TreasureHuntStatus::Draft)
            ->setCreator($user);
        $form = $this->createForm(TreasureHuntType::class, $hunt, ['user' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->applyEmblemImage($form, $hunt, $emblemUploader);
            $entityManager->persist($hunt);
            $entityManager->flush();

            $this->addFlash('success', 'Chasse créée. Ajoute-lui ses énigmes avant de la publier.');

            return $this->redirectToRoute('creator_hunt_index');
        }

        return $this->render('creator/hunt/new.html.twig', ['form' => $form]);
    }

    #[Route('/{id}/edit', name: 'creator_hunt_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TreasureHuntVoter::EDIT, 'hunt')]
    public function edit(Request $request, TreasureHunt $hunt, #[CurrentUser] User $user, EntityManagerInterface $entityManager, HuntEmblemUploader $emblemUploader, ParticipationRepository $participationRepository): Response
    {
        $form = $this->createForm(TreasureHuntType::class, $hunt, ['user' => $user]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $unusedImage = $this->applyEmblemImage($form, $hunt, $emblemUploader);
            $entityManager->flush();
            $emblemUploader->remove($unusedImage);
            $this->addFlash('success', 'Chasse enregistrée.');

            return $this->redirectToRoute('creator_hunt_index');
        }

        return $this->render('creator/hunt/edit.html.twig', [
            'hunt' => $hunt,
            'form' => $form,
            'life' => $participationRepository->summarizeHunt($hunt),
        ]);
    }

    #[Route('/{id}/publish', name: 'creator_hunt_publish', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TreasureHuntVoter::EDIT, 'hunt')]
    #[IsCsrfTokenValid('publish-hunt')]
    public function publish(TreasureHunt $hunt, EntityManagerInterface $entityManager, ClockInterface $clock): RedirectResponse
    {
        if (!$hunt->canBePublished()) {
            $this->addFlash('error', TreasureHuntStatus::Draft === $hunt->getStatus()
                ? 'Ajoute au moins une énigme avant de publier cette chasse.'
                : 'Seul un brouillon peut être publié.');

            return $this->redirectToRoute('creator_hunt_edit', ['id' => $hunt->getId()]);
        }

        $hunt->publish($clock->now());
        $entityManager->flush();
        $this->addFlash('success', sprintf('« %s » est publiée : les joueurs peuvent la rejoindre.', $hunt->getName()));

        return $this->redirectToRoute('creator_hunt_edit', ['id' => $hunt->getId()]);
    }

    #[Route('/{id}/archive', name: 'creator_hunt_archive', requirements: ['id' => '\d+'], methods: ['POST'])]
    #[IsGranted(TreasureHuntVoter::EDIT, 'hunt')]
    #[IsCsrfTokenValid('archive-hunt')]
    public function archive(TreasureHunt $hunt, EntityManagerInterface $entityManager): RedirectResponse
    {
        if (!$hunt->canBeArchived()) {
            $this->addFlash('error', 'Seule une chasse publiée peut être archivée.');

            return $this->redirectToRoute('creator_hunt_edit', ['id' => $hunt->getId()]);
        }

        $hunt->archive();
        $entityManager->flush();
        $this->addFlash('success', sprintf('« %s » est archivée : elle n’apparaît plus aux joueurs.', $hunt->getName()));

        return $this->redirectToRoute('creator_hunt_edit', ['id' => $hunt->getId()]);
    }

    #[Route('/{id}/delete', name: 'creator_hunt_delete', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    #[IsGranted(TreasureHuntVoter::EDIT, 'hunt')]
    public function delete(Request $request, TreasureHunt $hunt, EntityManagerInterface $entityManager, HuntEmblemUploader $emblemUploader): Response
    {
        if (!$hunt->canBeDeleted()) {
            $this->addFlash('error', 'Des joueurs ont déjà rejoint cette chasse : elle ne peut plus être supprimée.');

            return $this->redirectToRoute('creator_hunt_edit', ['id' => $hunt->getId()]);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('delete-hunt', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $name = $hunt->getName();
            $emblemImage = $hunt->getEmblemImagePath();
            $entityManager->remove($hunt);
            $entityManager->flush();
            $emblemUploader->remove($emblemImage);
            $this->addFlash('success', sprintf('La chasse « %s » est supprimée.', $name));

            return $this->redirectToRoute('creator_hunt_index');
        }

        return $this->render('creator/hunt/delete.html.twig', ['hunt' => $hunt]);
    }

    /**
     * Stores the uploaded emblem image, or drops the image when the box is ticked. Returns the
     * path of the file the hunt no longer uses, deleted only once the change is saved.
     *
     * @param FormInterface<mixed> $form
     */
    private function applyEmblemImage(FormInterface $form, TreasureHunt $hunt, HuntEmblemUploader $emblemUploader): ?string
    {
        $previous = $hunt->getEmblemImagePath();

        $image = $form->get('emblemImage')->getData();
        if ($image instanceof UploadedFile) {
            $hunt->setEmblemImagePath($emblemUploader->upload($image));

            return $previous;
        }

        if ($form->has('removeEmblemImage') && true === $form->get('removeEmblemImage')->getData()) {
            $hunt->setEmblemImagePath(null);

            return $previous;
        }

        return null;
    }
}

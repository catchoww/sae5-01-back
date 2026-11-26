<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Answer\FreeTextAnswerChecker;
use App\ApiResource\RiddleAnswer;
use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use App\Entity\TreasureHunt;
use App\Form\ChoiceRiddleType;
use App\Form\FreeTextRiddleType;
use App\Form\GeoRiddleType;
use App\Form\QrCodeRiddleType;
use App\Security\Voter\TreasureHuntVoter;
use App\Service\QrCodeImage;
use App\Service\QrCodeTokenGenerator;
use App\Service\RiddleImageUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Component\Security\Http\Attribute\IsGranted;

use function Symfony\Component\String\u;

/**
 * The course of a hunt: its riddles in order, of the four types. A QR code riddle gets its token
 * from the server; a position riddle asks for the point to reach and the radius around it.
 */
#[Route('/creator/hunts/{id}/riddles', requirements: ['id' => '\d+'])]
#[IsGranted(TreasureHuntVoter::EDIT, 'hunt')]
final class RiddleController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly RiddleImageUploader $imageUploader,
        private readonly QrCodeTokenGenerator $tokenGenerator,
    ) {
    }

    #[Route('', name: 'creator_riddle_index', methods: ['GET'])]
    public function index(TreasureHunt $hunt): Response
    {
        $rows = [];
        foreach ($hunt->getRiddles() as $riddle) {
            $rows[] = [
                'riddle' => $riddle,
                'type' => self::typeLabel($riddle),
                'editable' => null !== self::formTypeOf($riddle),
                'poster' => $riddle instanceof QrCodeRiddle,
            ];
        }

        return $this->render('creator/riddle/index.html.twig', ['hunt' => $hunt, 'rows' => $rows]);
    }

    #[Route('/new/{type}', name: 'creator_riddle_new', requirements: ['type' => 'free_text|choice|qr_code|position'], methods: ['GET', 'POST'])]
    public function new(Request $request, TreasureHunt $hunt, string $type): Response
    {
        if (!$hunt->canChangeItsCourse()) {
            return $this->locked($hunt);
        }

        $riddle = match ($type) {
            'choice' => new ChoiceRiddle(),
            'qr_code' => new QrCodeRiddle()->setExpectedToken($this->tokenGenerator->generate()),
            'position' => new GeoRiddle(),
            default => new FreeTextRiddle(),
        };
        $riddle->setOrderInHunt($hunt->nextRiddleOrder());
        $hunt->addRiddle($riddle);

        $form = $this->createForm((string) self::formTypeOf($riddle), $riddle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->storeImage($form, $riddle);
            $this->entityManager->persist($riddle);
            $this->entityManager->flush();
            $this->addFlash('success', 'Énigme ajoutée.');

            return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
        }

        return $this->render('creator/riddle/new.html.twig', [
            'hunt' => $hunt,
            'form' => $form,
            'type_label' => self::typeLabel($riddle),
        ]);
    }

    #[Route('/{riddleId}/edit', name: 'creator_riddle_edit', requirements: ['riddleId' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, TreasureHunt $hunt, #[MapEntity(id: 'riddleId')] Riddle $riddle): Response
    {
        $this->denyUnlessInHunt($hunt, $riddle);

        $formType = self::formTypeOf($riddle);
        if (null === $formType) {
            $this->addFlash('error', 'Ce type d’énigme ne se modifie pas ici.');

            return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
        }

        $form = $this->createForm($formType, $riddle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->storeImage($form, $riddle);
            $this->entityManager->flush();
            $this->addFlash('success', 'Énigme enregistrée.');

            return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
        }

        return $this->render('creator/riddle/edit.html.twig', [
            'hunt' => $hunt,
            'riddle' => $riddle,
            'form' => $form,
            'type_label' => self::typeLabel($riddle),
            'qr_code' => $riddle instanceof QrCodeRiddle,
        ]);
    }

    /**
     * The A5 poster of a QR code riddle, to print and put up at the halte: on screen a preview on
     * the wood, on paper the poster alone.
     */
    #[Route('/{riddleId}/poster', name: 'creator_riddle_poster', requirements: ['riddleId' => '\d+'], methods: ['GET'])]
    public function poster(TreasureHunt $hunt, #[MapEntity(id: 'riddleId')] Riddle $riddle, QrCodeImage $qrCodeImage): Response
    {
        $this->denyUnlessInHunt($hunt, $riddle);
        if (!$riddle instanceof QrCodeRiddle) {
            throw $this->createNotFoundException('Seule une énigme QR code a une affiche.');
        }

        // The halte number the players see: the riddle's place in the course, whatever its order value.
        $halte = 1 + (int) array_search($riddle, $hunt->getRiddles()->getValues(), true);

        return $this->render('creator/riddle/poster.html.twig', [
            'hunt' => $hunt,
            'riddle' => $riddle,
            'halte' => $halte,
            'halte_roman' => self::roman($halte),
            'qr_code' => $qrCodeImage->dataUri((string) $riddle->getExpectedToken()),
        ]);
    }

    /**
     * Draws a new token for a QR code riddle, when its poster was torn down or copied: the old
     * poster stops working, even for the players already on their way.
     */
    #[Route('/{riddleId}/token', name: 'creator_riddle_renew_token', requirements: ['riddleId' => '\d+'], methods: ['POST'])]
    #[IsCsrfTokenValid('renew-token')]
    public function renewToken(TreasureHunt $hunt, #[MapEntity(id: 'riddleId')] Riddle $riddle): RedirectResponse
    {
        $this->denyUnlessInHunt($hunt, $riddle);
        if (!$riddle instanceof QrCodeRiddle) {
            throw $this->createNotFoundException('Seule une énigme QR code a un code à renouveler.');
        }

        $riddle->setExpectedToken($this->tokenGenerator->generate());
        $this->entityManager->flush();
        $this->addFlash('success', 'Nouveau code généré : imprime la nouvelle affiche, l’ancienne ne marche plus.');

        return $this->redirectToRoute('creator_riddle_edit', ['id' => $hunt->getId(), 'riddleId' => $riddle->getId()]);
    }

    #[Route('/{riddleId}/move/{direction}', name: 'creator_riddle_move', requirements: ['riddleId' => '\d+', 'direction' => 'up|down'], methods: ['POST'])]
    #[IsCsrfTokenValid('move-riddle')]
    public function move(TreasureHunt $hunt, #[MapEntity(id: 'riddleId')] Riddle $riddle, string $direction): RedirectResponse
    {
        $this->denyUnlessInHunt($hunt, $riddle);
        if (!$hunt->canChangeItsCourse()) {
            return $this->locked($hunt);
        }

        $neighbour = $hunt->neighbourOf($riddle, 'up' === $direction ? -1 : 1);
        if (null !== $neighbour) {
            $this->entityManager->wrapInTransaction(function () use ($riddle, $neighbour): void {
                $order = (int) $riddle->getOrderInHunt();
                $neighbourOrder = (int) $neighbour->getOrderInHunt();

                // A hunt never has two riddles with the same order: one steps aside first.
                $riddle->setOrderInHunt(-1);
                $this->entityManager->flush();
                $neighbour->setOrderInHunt($order);
                $this->entityManager->flush();
                $riddle->setOrderInHunt($neighbourOrder);
                $this->entityManager->flush();
            });
        }

        return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
    }

    #[Route('/{riddleId}/delete', name: 'creator_riddle_delete', requirements: ['riddleId' => '\d+'], methods: ['GET', 'POST'])]
    public function delete(Request $request, TreasureHunt $hunt, #[MapEntity(id: 'riddleId')] Riddle $riddle): Response
    {
        $this->denyUnlessInHunt($hunt, $riddle);
        if (!$hunt->canChangeItsCourse()) {
            return $this->locked($hunt);
        }
        if (!$hunt->canDeleteARiddle()) {
            $this->addFlash('error', 'Une chasse publiée garde au moins une énigme : archive-la, ou ajoute d’abord une autre énigme.');

            return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
        }

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('delete-riddle', $request->getPayload()->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $imagePath = $riddle->getPlaceImagePath();
            $hunt->getRiddles()->removeElement($riddle);
            $this->entityManager->remove($riddle);
            $this->entityManager->flush();
            $this->imageUploader->remove($imagePath);
            $this->addFlash('success', 'Énigme supprimée.');

            return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
        }

        return $this->render('creator/riddle/delete.html.twig', ['hunt' => $hunt, 'riddle' => $riddle]);
    }

    /**
     * Accepts an answer the players gave, from « Ce qu'ils ont répondu ». Only the next attempts
     * are checked against it: the past ones, and the times, stay as they are.
     */
    #[Route('/{riddleId}/accepted-answers', name: 'creator_riddle_accept_answer', requirements: ['riddleId' => '\d+'], methods: ['POST'])]
    public function acceptAnswer(Request $request, TreasureHunt $hunt, #[MapEntity(id: 'riddleId')] Riddle $riddle, FreeTextAnswerChecker $checker): RedirectResponse
    {
        $this->denyUnlessInHunt($hunt, $riddle);
        // Checked here rather than with #[IsCsrfTokenValid], which runs before the access check.
        if (!$this->isCsrfTokenValid('accept-answer', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        $answer = new RiddleAnswer();
        $answer->text = u($request->getPayload()->getString('answer'))->collapseWhitespace()->toString();
        if (!$riddle instanceof FreeTextRiddle || '' === $answer->text) {
            throw new BadRequestHttpException('Seule une réponse libre peut être ajoutée aux réponses acceptées.');
        }

        if (!$checker->isRight($riddle, $answer)) {
            $riddle->setAcceptedAnswers([...$riddle->getAcceptedAnswers(), $answer->text]);
            $this->entityManager->flush();
        }
        $this->addFlash('success', \sprintf("«\u{a0}%s\u{a0}» est acceptée\u{a0}: les prochaines réponses en tiendront compte.", $answer->text));

        return $this->redirectToRoute('creator_result_index', [
            'id' => $hunt->getId(),
            'halte' => $riddle->getId(),
            '_fragment' => 'answers',
        ]);
    }

    /**
     * A riddle id typed in the URL of another hunt answers 404, even when both hunts are the user's.
     */
    private function denyUnlessInHunt(TreasureHunt $hunt, Riddle $riddle): void
    {
        if ($riddle->getTreasureHunt()?->getId() !== $hunt->getId()) {
            throw $this->createNotFoundException('Énigme introuvable dans cette chasse.');
        }
    }

    private function locked(TreasureHunt $hunt): RedirectResponse
    {
        $this->addFlash('error', 'Des joueurs ont déjà rejoint cette chasse : ses énigmes ne peuvent plus être ajoutées, supprimées ni déplacées.');

        return $this->redirectToRoute('creator_riddle_index', ['id' => $hunt->getId()]);
    }

    /**
     * @param FormInterface<mixed> $form
     */
    private function storeImage(FormInterface $form, Riddle $riddle): void
    {
        $image = $form->get('placeImage')->getData();
        if (!$image instanceof UploadedFile) {
            return;
        }

        $this->imageUploader->remove($riddle->getPlaceImagePath());
        $riddle->setPlaceImagePath($this->imageUploader->upload($image));
    }

    private static function formTypeOf(Riddle $riddle): ?string
    {
        return match (true) {
            $riddle instanceof FreeTextRiddle => FreeTextRiddleType::class,
            $riddle instanceof ChoiceRiddle => ChoiceRiddleType::class,
            $riddle instanceof QrCodeRiddle => QrCodeRiddleType::class,
            $riddle instanceof GeoRiddle => GeoRiddleType::class,
            default => null,
        };
    }

    /**
     * A halte number as the player app writes it, in Roman numerals.
     *
     * Exemples : 4 → "IV", 9 → "IX", 14 → "XIV"
     */
    private static function roman(int $number): string
    {
        $numerals = ['M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1];
        $roman = '';
        foreach ($numerals as $numeral => $value) {
            while ($number >= $value) {
                $roman .= $numeral;
                $number -= $value;
            }
        }

        return $roman;
    }

    private static function typeLabel(Riddle $riddle): string
    {
        return match (true) {
            $riddle instanceof FreeTextRiddle => 'Réponse libre',
            $riddle instanceof ChoiceRiddle => 'Choix',
            $riddle instanceof QrCodeRiddle => 'QR code',
            $riddle instanceof GeoRiddle => 'Position',
            default => 'Énigme',
        };
    }
}

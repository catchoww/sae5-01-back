<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Repository\CrewRepository;
use App\Repository\ParticipationRepository;
use App\Security\Voter\TreasureHuntVoter;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/creator/hunts/{id}/results', requirements: ['id' => '\d+'])]
#[IsGranted(TreasureHuntVoter::VIEW, 'hunt')]
final class ResultController extends AbstractController
{
    #[Route('', name: 'creator_result_index', methods: ['GET'])]
    public function index(
        #[MapEntity(id: 'id')] TreasureHunt $hunt,
        ParticipationRepository $participationRepository,
        CrewRepository $crewRepository,
    ): Response {
        return $this->render('creator/result/index.html.twig', [
            'hunt' => $hunt,
            'results' => $participationRepository->findResultsForHunt($hunt),
            'crewScores' => $crewRepository->scoresForHunt($hunt),
            'riddleCount' => $hunt->getRiddles()->count(),
        ]);
    }

    #[Route('/{participationId}', name: 'creator_result_show', requirements: ['participationId' => '\d+'], methods: ['GET'])]
    public function show(
        #[MapEntity(id: 'id')] TreasureHunt $hunt,
        #[MapEntity(id: 'participationId')] Participation $participation,
    ): Response {
        if ($participation->getTreasureHunt()?->getId() !== $hunt->getId()) {
            throw $this->createNotFoundException();
        }

        $progressByRiddle = [];
        foreach ($participation->getProgress() as $progress) {
            $progressByRiddle[$progress->getRiddle()?->getId()] = $progress;
        }

        return $this->render('creator/result/show.html.twig', [
            'hunt' => $hunt,
            'participation' => $participation,
            'progressByRiddle' => $progressByRiddle,
            'now' => new \DateTimeImmutable(),
        ]);
    }
}

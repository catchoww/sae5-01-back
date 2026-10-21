<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\TreasureHunt;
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
    public function index(#[MapEntity(id: 'id')] TreasureHunt $hunt, ParticipationRepository $participationRepository): Response
    {
        return $this->render('creator/result/index.html.twig', [
            'hunt' => $hunt,
            'results' => $participationRepository->findResultsForHunt($hunt),
            'riddleCount' => $hunt->getRiddles()->count(),
        ]);
    }
}

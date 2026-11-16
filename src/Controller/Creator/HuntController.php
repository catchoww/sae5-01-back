<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use App\Entity\User;
use App\Repository\TreasureHuntRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/creator/hunts')]
final class HuntController extends AbstractController
{
    #[Route('', name: 'creator_hunt_index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, TreasureHuntRepository $treasureHuntRepository): Response
    {
        return $this->render('creator/hunt/index.html.twig', [
            'rows' => $treasureHuntRepository->findForMemberWithCounts($user),
        ]);
    }
}

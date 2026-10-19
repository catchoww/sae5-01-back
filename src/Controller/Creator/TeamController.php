<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/creator/teams')]
final class TeamController extends AbstractController
{
    #[Route('', name: 'creator_team_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('creator/team/index.html.twig');
    }

    #[Route('/new', name: 'creator_team_new', methods: ['GET'])]
    public function new(): Response
    {
        return $this->render('creator/team/new.html.twig');
    }
}

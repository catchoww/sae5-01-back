<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/creator/hunts')]
final class HuntController extends AbstractController
{
    #[Route('', name: 'creator_hunt_index', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('creator/hunt/index.html.twig');
    }
}

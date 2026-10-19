<?php

declare(strict_types=1);

namespace App\Controller\Creator;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/creator/profile')]
final class ProfileController extends AbstractController
{
    #[Route('', name: 'creator_profile', methods: ['GET'])]
    public function show(): Response
    {
        return $this->render('creator/profile/show.html.twig');
    }
}

<?php

namespace App\DataFixtures;

use App\Factory\ChoiceRiddleFactory;
use App\Factory\FreeTextRiddleFactory;
use App\Factory\GeoRiddleFactory;
use App\Factory\ParticipationFactory;
use App\Factory\QrCodeRiddleFactory;
use App\Factory\TeamFactory;
use App\Factory\TreasureHuntFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $participant = UserFactory::createOne([
            'email' => 'joueur@test.com',
            'password' => 'azerty',
        ]);

        $designer1 = UserFactory::createOne(['email' => 'createur1@test.com']);
        $team1 = TeamFactory::createOne(['leader' => $designer1]);

        $designer2 = UserFactory::createOne(['email' => 'createur2@test.com']);
        $team2 = TeamFactory::createOne(['leader' => $designer2]);

        $publishedHunt1 = TreasureHuntFactory::createOne([
            'creator' => $designer1,
            'team' => $team1,
            'status' => 'published',
        ]);

        $publishedHunt2 = TreasureHuntFactory::createOne([
            'creator' => $designer2,
            'team' => $team2,
            'status' => 'published',
        ]);

        $hunts = [$publishedHunt1, $publishedHunt2];
        foreach ($hunts as $hunt) {
            FreeTextRiddleFactory::createOne(['treasureHunt' => $hunt]);
            ChoiceRiddleFactory::createOne(['treasureHunt' => $hunt]);
            QrCodeRiddleFactory::createOne(['treasureHunt' => $hunt]);
            GeoRiddleFactory::createOne(['treasureHunt' => $hunt]);
        }

        TreasureHuntFactory::createOne([
            'creator' => $designer1,
            'team' => $team1,
            'status' => 'draft',
        ]);

        ParticipationFactory::createOne([
            'participant' => $participant,
            'treasureHunt' => $publishedHunt1,
            'status' => 'in_progress',
            'finishedAt' => null,
        ]);

        ParticipationFactory::createOne([
            'participant' => $participant,
            'treasureHunt' => $publishedHunt2,
            'status' => 'completed',
            'finishedAt' => new \DateTime(),
        ]);
    }
}

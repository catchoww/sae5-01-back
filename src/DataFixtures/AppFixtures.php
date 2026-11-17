<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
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
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public const string DEMO_PLAYER = 'demo-player';
    public const string CREW_HUNT = 'crew-hunt';

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $participant = new User();
        $participant->setEmail('joueur@test.com');
        $participant->setFirstName('test');
        $participant->setLastName('Test');
        $participant->setPassword($this->passwordHasher->hashPassword($participant, 'azerty'));
        $manager->persist($participant);
        $this->addReference(self::DEMO_PLAYER, $participant);

        $designer1 = UserFactory::createOne(['email' => 'createur1@test.com']);
        $team1 = TeamFactory::createOne(['leader' => $designer1]);

        $designer2 = UserFactory::createOne(['email' => 'createur2@test.com']);
        $team2 = TeamFactory::createOne(['leader' => $designer2]);

        $publishedHunt1 = TreasureHuntFactory::createOne([
            'creator' => $designer1,
            'team' => $team1,
            'status' => TreasureHuntStatus::Published,
            'area' => 'Bâtiment M',
            'difficulty' => HuntDifficulty::Easy,
            'emblem' => HuntEmblem::Crown,
        ]);
        $this->addReference(self::CREW_HUNT, $publishedHunt1);

        $publishedHunt2 = TreasureHuntFactory::createOne([
            'creator' => $designer2,
            'team' => $team2,
            'status' => TreasureHuntStatus::Published,
            'area' => 'Bibliothèque universitaire',
            'difficulty' => HuntDifficulty::Hard,
            'emblem' => HuntEmblem::Lighthouse,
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
            'status' => TreasureHuntStatus::Draft,
            'area' => 'Parvis de l’IUT',
            'emblem' => HuntEmblem::Anchor,
        ]);

        ParticipationFactory::createOne([
            'participant' => $participant,
            'treasureHunt' => $publishedHunt1,
            'status' => ParticipationStatus::InProgress,
            'finishedAt' => null,
        ]);

        ParticipationFactory::createOne([
            'participant' => $participant,
            'treasureHunt' => $publishedHunt2,
            'status' => ParticipationStatus::Finished,
            'finishedAt' => new \DateTimeImmutable(),
        ]);
        $manager->flush();
    }
}

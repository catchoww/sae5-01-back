<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Service\JoinCodeGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * The games of the published hunts besides Barbe-Noire, so that each leaderboard ranks between
 * 5 and 10 lines. Some players come back from one hunt to the next: their profile holds several
 * seals.
 */
final class LeaderboardFixtures extends Fixture implements DependentFixtureInterface
{
    use PlaysHunts;

    public function __construct(
        private readonly JoinCodeGenerator $joinCodeGenerator,
    ) {
    }

    public function getDependencies(): array
    {
        return [AppFixtures::class, CrewFixtures::class, DemoHuntFixtures::class, CampusHuntsFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $this->playTheLighthouse($manager);
        $this->playTheCompass($manager);
        $this->playTheWatchtower($manager);
        $this->playTheDefenceHunt($manager);

        $manager->flush();
    }

    private function playTheLighthouse(ObjectManager $manager): void
    {
        $hunt = $this->getReference(AppFixtures::SECOND_HUNT, TreasureHunt::class);
        $boucaniers = $this->crew($manager, 'Les Boucaniers', $this->joinCodeGenerator->generate());

        $this->play($manager, $hunt, $this->member($manager, $boucaniers, 'Camille', 'Rousseau'), $boucaniers, '-11 days 15:00', [180, 240, 200, 300], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->member($manager, $boucaniers, 'Léo', 'Marchal'), $boucaniers, '-11 days 15:05', [260, 310, 280, 340], ParticipationStatus::Finished, [1 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Inès', 'Roux'), null, '-8 days 17:30', [200, 260, 230, 290], ParticipationStatus::Finished, [2 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Gabriel', 'Henry'), null, '-7 days 12:00', [320, 280, 250, 410], ParticipationStatus::Finished, [1 => 2]);
        $this->play($manager, $hunt, $this->player($manager, 'Alice', 'Lemoine'), null, '-6 days 18:00', [240, 230, 210, 280], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Adam', 'Renaud'), null, '-4 days 11:00', [500, null], ParticipationStatus::Abandoned);
        $this->play($manager, $hunt, $this->player($manager, 'Jules', 'Dupuis'), null, '-3 days 16:00', [400, 320, 330, 500], ParticipationStatus::Finished, [0 => 1, 2 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Clara', 'Brun'), null, '-2 hours', [350, null], ParticipationStatus::InProgress, [1 => 1]);
    }

    /**
     * Three players wrote « West » at the fourth halte: the results page offers to accept it.
     */
    private function playTheCompass(ObjectManager $manager): void
    {
        $hunt = $this->getReference(CampusHuntsFixtures::COMPASS_HUNT, TreasureHunt::class);
        $bordee = $this->crew($manager, 'La Bordée', $this->joinCodeGenerator->generate());

        $this->play($manager, $hunt, $this->member($manager, $bordee, 'Manon', 'Perrin'), $bordee, '-8 days 10:00', [190, 280, 170, 150, 380], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->member($manager, $bordee, 'Arthur', 'Colin'), $bordee, '-8 days 10:02', [230, 330, 240, 210, 460], ParticipationStatus::Finished, [0 => 1]);
        $this->play($manager, $hunt, $this->member($manager, $bordee, 'Louise', 'Chevalier'), $bordee, '-8 days 10:04', [210, 300, 260, 190, 400], ParticipationStatus::Finished, [3 => ['Est']]);
        $this->play($manager, $hunt, $this->player($manager, 'Yanis', 'Bertrand'), null, '-6 days 09:30', [170, 260, 180, 160, 350], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Emma', 'Gauthier'), null, '-5 days 16:00', [250, 320, 220, 240, 430], ParticipationStatus::Finished, [3 => ['West']]);
        $this->play($manager, $hunt, $this->player($manager, 'Raphaël', 'Morel'), null, '-4 days 13:00', [280, 350, 320, 230, 500], ParticipationStatus::Finished, [3 => ['West']]);
        $this->play($manager, $hunt, $this->player($manager, 'Lou', 'Picard'), null, '-3 days 11:00', [220, 290, 210, 270, 390], ParticipationStatus::Finished, [3 => ['Oest', 'West']]);
        $this->play($manager, $hunt, $this->getReference(AppFixtures::DEMO_PLAYER, User::class), null, '-2 days 14:00', [240, 310, 200, 260, 420], ParticipationStatus::Finished, [2 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Rose', 'Masson'), null, '-5 hours', [300, 380], ParticipationStatus::InProgress);
        $this->play($manager, $hunt, $this->member($manager, $bordee, 'Théo', 'Caron'), $bordee, '-50 minutes', [260, 340, null], ParticipationStatus::InProgress);
        $this->register($manager, $hunt, $this->player($manager, 'Nolan', 'Fleury'), null);
    }

    /**
     * Three players wrote « Puits » at the third halte: the results page offers to accept it.
     */
    private function playTheWatchtower(ObjectManager $manager): void
    {
        $hunt = $this->getReference(CampusHuntsFixtures::WATCHTOWER_HUNT, TreasureHunt::class);
        $flibustiers = $this->crew($manager, 'Les Flibustiers', $this->joinCodeGenerator->generate());
        $gabriel = $this->player($manager, 'Gabriel', 'Henry');
        $alice = $this->player($manager, 'Alice', 'Lemoine');
        $this->join($manager, $flibustiers, $gabriel, '-12 days');
        $this->join($manager, $flibustiers, $alice, '-12 days');

        $this->play($manager, $hunt, $gabriel, $flibustiers, '-6 days 14:00', [210, 260, 300, 190, 380], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $alice, $flibustiers, '-6 days 14:03', [240, 300, 350, 220, 410], ParticipationStatus::Finished, [3 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Jade', 'Fontaine'), null, '-5 days 10:30', [180, 240, 280, 170, 330], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Mathis', 'Leclerc'), null, '-4 days 15:00', [260, 320, 420, 240, 450], ParticipationStatus::Finished, [2 => ['Puits']]);
        $this->play($manager, $hunt, $this->player($manager, 'Jules', 'Dupuis'), null, '-4 days 09:00', [320, null], ParticipationStatus::Abandoned);
        $this->play($manager, $hunt, $this->player($manager, 'Anna', 'Robin'), null, '-3 days 17:00', [230, 280, 380, 210, 400], ParticipationStatus::Finished, [1 => 1, 2 => ['Puits']]);
        $this->play($manager, $hunt, $this->player($manager, 'Théo', 'Caron'), null, '-2 days 12:00', [300, 350, 480, 260, 520], ParticipationStatus::Finished, [2 => ['Une tombe', 'Puits']]);
        $this->play($manager, $hunt, $this->player($manager, 'Camille', 'Rousseau'), null, '-1 day 18:00', [200, 250, 310, 200, 360], ParticipationStatus::Finished, [0 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Nolan', 'Fleury'), null, '-30 minutes', [290, null], ParticipationStatus::InProgress);
    }

    /**
     * Four more players finished the defence hunt the day before, none of them with « Rheims »:
     * the run of the defence still writes it for the third time.
     */
    private function playTheDefenceHunt(ObjectManager $manager): void
    {
        $hunt = $manager->getRepository(TreasureHunt::class)->findOneBy(['name' => DemoHuntFixtures::NAME]);
        if (null === $hunt) {
            throw new \LogicException('The defence hunt is loaded by DemoHuntFixtures.');
        }

        $this->play($manager, $hunt, $this->player($manager, 'Manon', 'Perrin'), null, '-22 hours', [80, 35, 160, 140], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Léo', 'Marchal'), null, '-15 hours', [120, 50, 210, 190], ParticipationStatus::Finished, [1 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Lou', 'Picard'), null, '-10 hours', [110, 60, 260, 170], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Rose', 'Masson'), null, '-6 hours', [150, 45, 300, 220], ParticipationStatus::Finished, [2 => 1]);
    }
}

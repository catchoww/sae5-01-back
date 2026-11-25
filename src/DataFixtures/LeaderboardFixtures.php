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
}

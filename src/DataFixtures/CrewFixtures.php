<?php

namespace App\DataFixtures;

use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\UserFactory;
use App\Service\JoinCodeGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * The games of the demo dataset, for the leaderboard, the results page and the front. On the first
 * published hunt: two crews, solo players at each stage of a game and the demo player's game in
 * progress. On the second one: the demo player's finished game.
 */
class CrewFixtures extends Fixture implements DependentFixtureInterface
{
    use PlaysHunts;

    public const string ECUMEURS_JOIN_CODE = 'ECUMEURS';

    public function __construct(
        private readonly JoinCodeGenerator $joinCodeGenerator,
    ) {
    }

    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $hunt = $this->getReference(AppFixtures::CREW_HUNT, TreasureHunt::class);
        $demoPlayer = $this->getReference(AppFixtures::DEMO_PLAYER, User::class);

        $ecumeurs = $this->crew($manager, 'Les Écumeurs', self::ECUMEURS_JOIN_CODE);
        $lina = $this->member($manager, $ecumeurs, 'Lina', 'Moreau');
        $tom = $this->member($manager, $ecumeurs, 'Tom', 'Garnier');
        $this->play($manager, $hunt, $lina, $ecumeurs, '-9 days 14:00', [240, 310, 190, 365], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $tom, $ecumeurs, '-9 days 14:05', [300, 420, 260, 480], ParticipationStatus::Finished, [1 => 2]);
        $this->join($manager, $ecumeurs, $demoPlayer, '-3 days');

        $quartDeNuit = $this->crew($manager, 'Quart de Nuit', $this->joinCodeGenerator->generate());
        $ines = $this->member($manager, $quartDeNuit, 'Inès', 'Roux');
        $malo = $this->member($manager, $quartDeNuit, 'Malo', 'Petit');
        $noe = $this->member($manager, $quartDeNuit, 'Noé', 'Lambert');
        $sacha = $this->member($manager, $quartDeNuit, 'Sacha', 'Girard');
        $jade = UserFactory::createOne(['firstName' => 'Jade', 'lastName' => 'Fontaine']);
        $this->play($manager, $hunt, $ines, $quartDeNuit, '-6 days 20:00', [280, 350, 230, 400], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $malo, $quartDeNuit, '-6 days 20:10', [350, 500, 310, 520], ParticipationStatus::Finished, [0 => 1, 2 => 1]);
        $this->play($manager, $hunt, $jade, $quartDeNuit, '-6 days 21:00', [260, 330, 250, 390], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $noe, $quartDeNuit, '-40 minutes', [600, 540, null], ParticipationStatus::InProgress, [2 => 1]);
        $this->play($manager, $hunt, $sacha, $quartDeNuit, '-5 days 19:00', [700, null], ParticipationStatus::Abandoned);

        $soloPlayer = UserFactory::createOne(['firstName' => 'Yanis', 'lastName' => 'Bertrand']);
        $this->play($manager, $hunt, $soloPlayer, null, '-4 days 11:00', [270, 380, 220, 410], ParticipationStatus::Finished);
        $pausedPlayer = UserFactory::createOne(['firstName' => 'Elsa', 'lastName' => 'Marchand']);
        $this->play($manager, $hunt, $pausedPlayer, null, '-3 hours', [330, 450], ParticipationStatus::InProgress, [1 => 1]);
        $this->register($manager, $hunt, UserFactory::createOne(['firstName' => 'Rayan', 'lastName' => 'Dumont']), null);

        $this->play($manager, $hunt, $demoPlayer, null, '-12 minutes', [380, null], ParticipationStatus::InProgress, [1 => 1]);
        $secondHunt = $this->getReference(AppFixtures::SECOND_HUNT, TreasureHunt::class);
        $this->play($manager, $secondHunt, $demoPlayer, null, '-5 days 10:00', [210, 290, 330, 260], ParticipationStatus::Finished, [2 => 1]);

        $vigies = $this->crew($manager, 'Les Vigies', $this->joinCodeGenerator->generate());
        $this->join($manager, $vigies, $demoPlayer, '-2 days');
        $this->member($manager, $vigies, 'Hugo', 'Leroy');

        $manager->flush();
    }
}

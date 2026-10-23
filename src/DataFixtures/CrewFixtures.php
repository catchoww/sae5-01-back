<?php

namespace App\DataFixtures;

use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\UserFactory;
use App\Service\JoinCodeGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Two crews and a solo player on the first published hunt, for the leaderboard and the results page.
 * Each riddle takes a given number of seconds; the time limits and the penalties go through
 * Participation::elapsedSeconds(), as in the game.
 */
class CrewFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ECUMEURS_JOIN_CODE = 'ECUMEURS';

    private const int PAUSE_BETWEEN_RIDDLES = 120;

    private TreasureHunt $hunt;

    /** @var list<Riddle> in hunt order */
    private array $riddles;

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
        $this->hunt = $this->getReference(AppFixtures::CREW_HUNT, TreasureHunt::class);
        $this->riddles = $manager->getRepository(Riddle::class)->findBy(['treasureHunt' => $this->hunt], ['orderInHunt' => 'ASC']);
        $demoPlayer = $this->getReference(AppFixtures::DEMO_PLAYER, User::class);

        $ecumeurs = $this->crew($manager, 'Les Écumeurs', self::ECUMEURS_JOIN_CODE);
        $lina = $this->member($manager, $ecumeurs, 'Lina', 'Moreau');
        $tom = $this->member($manager, $ecumeurs, 'Tom', 'Garnier');
        $this->play($manager, $lina, $ecumeurs, '-9 days 14:00', [240, 310, 190, 365], ParticipationStatus::Finished);
        $this->play($manager, $tom, $ecumeurs, '-9 days 14:05', [300, 420, 260, 480], ParticipationStatus::Finished, [1 => 2]);
        $this->join($manager, $ecumeurs, $demoPlayer, '-3 days');

        $quartDeNuit = $this->crew($manager, 'Quart de Nuit', $this->joinCodeGenerator->generate());
        $ines = $this->member($manager, $quartDeNuit, 'Inès', 'Roux');
        $malo = $this->member($manager, $quartDeNuit, 'Malo', 'Petit');
        $noe = $this->member($manager, $quartDeNuit, 'Noé', 'Lambert');
        $sacha = $this->member($manager, $quartDeNuit, 'Sacha', 'Girard');
        $jade = UserFactory::createOne(['firstName' => 'Jade', 'lastName' => 'Fontaine']);
        $this->play($manager, $ines, $quartDeNuit, '-6 days 20:00', [280, 350, 230, 400], ParticipationStatus::Finished);
        $this->play($manager, $malo, $quartDeNuit, '-6 days 20:10', [350, 500, 310, 520], ParticipationStatus::Finished, [0 => 1, 2 => 1]);
        $this->play($manager, $jade, $quartDeNuit, '-6 days 21:00', [260, 330, 250, 390], ParticipationStatus::Finished);
        $this->play($manager, $noe, $quartDeNuit, '-40 minutes', [600, 540], ParticipationStatus::InProgress);
        $this->play($manager, $sacha, $quartDeNuit, '-5 days 19:00', [700], ParticipationStatus::Abandoned);

        $soloPlayer = UserFactory::createOne(['firstName' => 'Yanis', 'lastName' => 'Bertrand']);
        $this->play($manager, $soloPlayer, null, '-4 days 11:00', [270, 380, 220, 410], ParticipationStatus::Finished);

        $vigies = $this->crew($manager, 'Les Vigies', $this->joinCodeGenerator->generate());
        $this->join($manager, $vigies, $demoPlayer, '-2 days');
        $this->member($manager, $vigies, 'Hugo', 'Leroy');

        $manager->flush();
    }

    private function crew(ObjectManager $manager, string $name, string $joinCode): Crew
    {
        $crew = new Crew();
        $crew->setName($name);
        $crew->setJoinCode($joinCode);
        $crew->setCreatedAt(new \DateTimeImmutable('-14 days'));
        $manager->persist($crew);

        return $crew;
    }

    private function member(ObjectManager $manager, Crew $crew, string $firstName, string $lastName): User
    {
        $member = UserFactory::createOne(['firstName' => $firstName, 'lastName' => $lastName]);
        $this->join($manager, $crew, $member, '-12 days');

        return $member;
    }

    private function join(ObjectManager $manager, Crew $crew, User $member, string $joinedAt): void
    {
        $membership = new CrewMembership();
        $membership->setCrew($crew);
        $membership->setMember($member);
        $membership->setJoinedAt(new \DateTimeImmutable($joinedAt));
        $manager->persist($membership);
    }

    /**
     * Plays the riddles in hunt order, one per solving time: once the times run out, the next riddle
     * stays unlocked and unsolved. A finished participation therefore needs one time per riddle.
     *
     * @param list<int>       $solvingSeconds
     * @param array<int, int> $wrongAnswers   by riddle index, each one costs the riddle's penalty
     */
    private function play(ObjectManager $manager, User $player, ?Crew $crew, string $startedAt, array $solvingSeconds, ParticipationStatus $status, array $wrongAnswers = []): void
    {
        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($this->hunt);
        $participation->setCrew($crew);
        $participation->setStatus($status);
        $participation->setStartedAt(new \DateTimeImmutable($startedAt));
        $manager->persist($participation);

        $unlockedAt = $participation->getStartedAt();
        $solvedAt = null;
        foreach ($this->riddles as $index => $riddle) {
            $progress = new RiddleProgress();
            $progress->setRiddle($riddle);
            $progress->setUnlockedAt($unlockedAt);
            $participation->addProgress($progress);
            $manager->persist($progress);

            if (!isset($solvingSeconds[$index])) {
                break;
            }

            $wrong = $wrongAnswers[$index] ?? 0;
            $solvedAt = $unlockedAt->modify(\sprintf('+%d seconds', $solvingSeconds[$index]));
            $progress->setSolvedAt($solvedAt);
            $progress->setAttemptCount($wrong + 1);
            $progress->setPenaltySeconds($wrong * (int) $riddle->getPenaltySeconds());
            $unlockedAt = $solvedAt->modify(\sprintf('+%d seconds', self::PAUSE_BETWEEN_RIDDLES));
        }

        if (ParticipationStatus::Finished === $status) {
            $participation->setFinishedAt($solvedAt);
            $participation->setTotalTimeSeconds($participation->elapsedSeconds($solvedAt));
        }
    }
}

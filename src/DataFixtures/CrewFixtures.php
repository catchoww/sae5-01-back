<?php

namespace App\DataFixtures;

use App\ApiResource\RiddleAnswer;
use App\Entity\ChoiceRiddle;
use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\Participation;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Factory\AttemptFactory;
use App\Factory\UserFactory;
use App\Service\JoinCodeGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * The games of the demo dataset, for the leaderboard, the results page and the front. On the first
 * published hunt: two crews, solo players at each stage of a game and the demo player's game in
 * progress. On the second one: the demo player's finished game.
 * Each riddle takes a given number of seconds; the time limits and the penalties go through
 * Participation::elapsedSeconds(), as in the game.
 */
class CrewFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ECUMEURS_JOIN_CODE = 'ECUMEURS';

    private const int PAUSE_BETWEEN_RIDDLES = 120;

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

    private function register(ObjectManager $manager, TreasureHunt $hunt, User $player, ?Crew $crew): Participation
    {
        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($hunt);
        $participation->setCrew($crew);
        $participation->setStatus(ParticipationStatus::Registered);
        $manager->persist($participation);

        return $participation;
    }

    /**
     * Plays the riddles in hunt order, one per entry of $solvingSeconds: the seconds the riddle took,
     * or null for the riddle being played. Without a null, an unfinished game is paused between two
     * riddles. A finished participation therefore needs one time per riddle.
     *
     * @param list<int|null>  $solvingSeconds
     * @param array<int, int> $wrongAnswers   by riddle index, each one costs the riddle's penalty
     */
    private function play(ObjectManager $manager, TreasureHunt $hunt, User $player, ?Crew $crew, string $startedAt, array $solvingSeconds, ParticipationStatus $status, array $wrongAnswers = []): void
    {
        $unlockedAt = new \DateTimeImmutable($startedAt);
        $participation = $this->register($manager, $hunt, $player, $crew);
        $participation->setStatus($status);
        $participation->setStartedAt($unlockedAt);

        $riddles = $manager->getRepository(Riddle::class)->findBy(['treasureHunt' => $hunt], ['orderInHunt' => 'ASC']);
        $solvedAt = null;
        foreach ($solvingSeconds as $index => $seconds) {
            $solvedAt = null === $seconds ? null : $unlockedAt->modify(\sprintf('+%d seconds', $seconds));

            $progress = new RiddleProgress();
            $progress->setRiddle($riddles[$index]);
            $progress->setUnlockedAt($unlockedAt);
            $progress->setSolvedAt($solvedAt);
            $participation->addProgress($progress);
            $manager->persist($progress);
            $this->answer($progress, $wrongAnswers[$index] ?? 0);

            if (null === $solvedAt) {
                break;
            }

            $unlockedAt = $solvedAt->modify(\sprintf('+%d seconds', self::PAUSE_BETWEEN_RIDDLES));
        }

        if (ParticipationStatus::Finished === $status) {
            $participation->setFinishedAt($solvedAt);
            $participation->setTotalTimeSeconds($participation->elapsedSeconds($solvedAt));
        }
    }

    /**
     * The wrong answers are spread over the riddle's time; a solved riddle ends on the right answer.
     */
    private function answer(RiddleProgress $progress, int $wrongAnswers): void
    {
        $riddle = $progress->getRiddle();
        $unlockedAt = $progress->getUnlockedAt();
        $solvedAt = $progress->getSolvedAt();
        $seconds = ($solvedAt ?? new \DateTimeImmutable())->getTimestamp() - $unlockedAt->getTimestamp();

        for ($i = 1; $i <= $wrongAnswers; ++$i) {
            AttemptFactory::createOne([
                'riddleProgress' => $progress,
                'submittedAt' => $unlockedAt->modify(\sprintf('+%d seconds', intdiv($seconds * $i, $wrongAnswers + 1))),
            ] + $this->wrongAnswer($riddle));
        }

        if (null !== $solvedAt) {
            AttemptFactory::createOne([
                'riddleProgress' => $progress,
                'correct' => true,
                'submittedAnswer' => $this->rightAnswer($riddle),
                'submittedAt' => $solvedAt,
            ]);
        }

        $progress->setAttemptCount($wrongAnswers + (null === $solvedAt ? 0 : 1));
        $progress->setPenaltySeconds($wrongAnswers * (int) $riddle->getPenaltySeconds());
    }

    private function rightAnswer(Riddle $riddle): string
    {
        $answer = new RiddleAnswer();
        if ($riddle instanceof FreeTextRiddle) {
            $answer->text = $riddle->getAcceptedAnswers()[0];
        } elseif ($riddle instanceof ChoiceRiddle) {
            $answer->choiceIds = array_values($riddle->getCorrectChoiceIds());
        } elseif ($riddle instanceof QrCodeRiddle) {
            $answer->token = (string) $riddle->getExpectedToken();
        } elseif ($riddle instanceof GeoRiddle) {
            $answer->latitude = (float) $riddle->getLatitude();
            $answer->longitude = (float) $riddle->getLongitude();
        } else {
            throw new \LogicException(\sprintf('No right answer for a %s.', $riddle::class));
        }

        return $answer->summary();
    }

    /**
     * A wrong answer of the riddle's kind; a free text riddle keeps the words drawn by AttemptFactory.
     *
     * @return array{submittedAnswer?: string}
     */
    private function wrongAnswer(Riddle $riddle): array
    {
        $answer = new RiddleAnswer();
        if ($riddle instanceof ChoiceRiddle) {
            $wrongIds = array_diff(array_column($riddle->getChoices(), 'id'), $riddle->getCorrectChoiceIds());
            $answer->choiceIds = [(string) reset($wrongIds)];
        } elseif ($riddle instanceof QrCodeRiddle) {
            $answer->token = 'AFFICHE-DU-VOISIN';
        } elseif ($riddle instanceof GeoRiddle) {
            $answer->latitude = 49.2583;
            $answer->longitude = 4.0317;
        } else {
            return [];
        }

        return ['submittedAnswer' => $answer->summary()];
    }
}

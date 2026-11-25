<?php

declare(strict_types=1);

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
use Doctrine\Persistence\ObjectManager;

/**
 * The crews and the games of the fixtures, played as in the game. Each riddle takes a given
 * number of seconds; the time limits and the penalties go through Participation::elapsedSeconds().
 */
trait PlaysHunts
{
    private const int PAUSE_BETWEEN_RIDDLES = 120;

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
     * The player of that name, created at their first game: one who comes back to another hunt
     * keeps the same account.
     */
    private function player(ObjectManager $manager, string $firstName, string $lastName): User
    {
        return $manager->getRepository(User::class)->findOneBy(['firstName' => $firstName, 'lastName' => $lastName])
            ?? UserFactory::createOne(['firstName' => $firstName, 'lastName' => $lastName]);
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
     * @param list<int|null>               $solvingSeconds
     * @param array<int, int|list<string>> $wrongAnswers   by riddle index, how many wrong answers or the ones written; each one costs the riddle's penalty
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
     * A count draws the wrong answers, a list of texts writes them on a free text riddle.
     *
     * @param int|list<string> $wrongAnswers
     */
    private function answer(RiddleProgress $progress, int|array $wrongAnswers): void
    {
        $riddle = $progress->getRiddle();
        $unlockedAt = $progress->getUnlockedAt();
        $solvedAt = $progress->getSolvedAt();
        $seconds = ($solvedAt ?? new \DateTimeImmutable())->getTimestamp() - $unlockedAt->getTimestamp();
        $written = \is_int($wrongAnswers) ? array_fill(0, $wrongAnswers, null) : $wrongAnswers;

        foreach ($written as $index => $text) {
            AttemptFactory::createOne([
                'riddleProgress' => $progress,
                'submittedAt' => $unlockedAt->modify(\sprintf('+%d seconds', intdiv($seconds * ($index + 1), \count($written) + 1))),
            ] + (null === $text ? $this->wrongAnswer($riddle) : ['submittedAnswer' => AttemptFactory::text($text)]));
        }

        if (null !== $solvedAt) {
            AttemptFactory::createOne([
                'riddleProgress' => $progress,
                'correct' => true,
                'submittedAnswer' => $this->rightAnswer($riddle),
                'submittedAt' => $solvedAt,
            ]);
        }

        $progress->setAttemptCount(\count($written) + (null === $solvedAt ? 0 : 1));
        $progress->setPenaltySeconds(\count($written) * (int) $riddle->getPenaltySeconds());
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

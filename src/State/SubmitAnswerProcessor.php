<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProcessorInterface;
use App\Answer\AnswerChecker;
use App\ApiResource\AnswerResult;
use App\ApiResource\RiddleAnswer;
use App\Entity\Attempt;
use App\Entity\Riddle;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Repository\ParticipationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Checks an answer to the running riddle. Wrong: the riddle's penalty is added. Right: the
 * clock stops until the player opens the next riddle, or the hunt ends on the last one.
 *
 * @implements ProcessorInterface<RiddleAnswer, AnswerResult>
 */
final readonly class SubmitAnswerProcessor implements ProcessorInterface
{
    /**
     * @param iterable<AnswerChecker> $checkers
     */
    public function __construct(
        private Security $security,
        private EntityManagerInterface $entityManager,
        private ParticipationRepository $participationRepository,
        private ClockInterface $clock,
        #[AutowireIterator(AnswerChecker::class)]
        private iterable $checkers,
    ) {
    }

    public function process(mixed $data, Operation $operation, array $uriVariables = [], array $context = []): AnswerResult
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The participation routes need a signed-in user.');
        }

        // The participation stays locked until the commit: two answers sent at once are checked
        // one after the other, the second one against what the first one wrote.
        $connection = $this->entityManager->getConnection();
        $connection->beginTransaction();
        try {
            $result = $this->check($player, (int) $uriVariables['id'], $data);
            $this->entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }

        return $result;
    }

    private function check(User $player, int $participationId, RiddleAnswer $data): AnswerResult
    {
        $participation = $this->participationRepository->findForUpdate($participationId);
        if (null === $participation) {
            throw new NotFoundHttpException('Participation introuvable.');
        }

        if ($participation->getParticipant()?->getId() !== $player->getId()) {
            throw new AccessDeniedHttpException("Cette participation n'est pas la tienne.");
        }

        $progress = $participation->getRunningProgress();
        $riddle = $progress?->getRiddle();
        if (ParticipationStatus::InProgress !== $participation->getStatus() || null === $progress || null === $riddle) {
            throw new ConflictHttpException('Aucune énigme en cours : ouvre la suivante avant de répondre.');
        }

        $correct = $this->checkerFor($riddle)->isRight($riddle, $data);
        $now = $this->clock->now();

        $attempt = new Attempt()
            ->setSubmittedAnswer($data->summary())
            ->setCorrect($correct)
            ->setSubmittedAt($now);
        $progress->addValidate($attempt);
        $progress->setAttemptCount(($progress->getAttemptCount() ?? 0) + 1);
        $this->entityManager->persist($attempt);

        $penaltyAdded = 0;
        $finished = false;
        if (!$correct) {
            $penaltyAdded = $riddle->getPenaltySeconds() ?? 0;
            $progress->setPenaltySeconds(($progress->getPenaltySeconds() ?? 0) + $penaltyAdded);
        } else {
            $progress->setSolvedAt($now);
            // One progress per unlocked riddle: as many as riddles means this was the last one.
            if ($participation->getProgress()->count() < $participation->getTotalRiddles()) {
                $participation->setStatus(ParticipationStatus::Paused);
            } else {
                $participation
                    ->setStatus(ParticipationStatus::Finished)
                    ->setFinishedAt($now)
                    ->setTotalTimeSeconds($participation->elapsedSeconds($now));
                $finished = true;
            }
        }

        return new AnswerResult($correct, $penaltyAdded, $progress->getAttemptCount() ?? 0, $finished);
    }

    private function checkerFor(Riddle $riddle): AnswerChecker
    {
        foreach ($this->checkers as $checker) {
            if ($checker->supports($riddle)) {
                return $checker;
            }
        }

        throw new \LogicException(\sprintf('No answer checker for %s.', $riddle::class));
    }
}

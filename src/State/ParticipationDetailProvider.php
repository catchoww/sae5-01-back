<?php

declare(strict_types=1);

namespace App\State;

use ApiPlatform\Metadata\Operation;
use ApiPlatform\State\ProviderInterface;
use App\ApiResource\ParticipationDetail;
use App\ApiResource\Riddle\ChoiceRiddleView;
use App\ApiResource\Riddle\FoundRiddleView;
use App\ApiResource\Riddle\FreeTextRiddleView;
use App\ApiResource\Riddle\GeoRiddleView;
use App\ApiResource\Riddle\QrCodeRiddleView;
use App\ApiResource\Riddle\RiddleProgressView;
use App\ApiResource\Riddle\RiddleView;
use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\Participation;
use App\Entity\QrCodeRiddle;
use App\Entity\RiddleProgress;
use App\Entity\User;
use App\Repository\ParticipationRepository;
use App\Service\HalteZoneDrawer;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Builds GET /api/participations/{id} for the participant only.
 *
 * @implements ProviderInterface<ParticipationDetail>
 */
final readonly class ParticipationDetailProvider implements ProviderInterface
{
    public function __construct(
        private Security $security,
        private ParticipationRepository $participationRepository,
        private ClockInterface $clock,
        private HalteZoneDrawer $zoneDrawer,
    ) {
    }

    public function provide(Operation $operation, array $uriVariables = [], array $context = []): ?ParticipationDetail
    {
        $player = $this->security->getUser();
        if (!$player instanceof User) {
            throw new \LogicException('The participation routes need a signed-in user.');
        }

        $participation = $this->participationRepository->find($uriVariables['id']);
        if (null === $participation) {
            return null;
        }
        if ($participation->getParticipant()?->getId() !== $player->getId()) {
            throw new AccessDeniedHttpException('Cette participation ne t’appartient pas.');
        }

        $running = $participation->getRunningProgress();

        $detail = new ParticipationDetail();
        $detail->id = (int) $participation->getId();
        $detail->status = $participation->getStatus();
        $detail->startedAt = $participation->getStartedAt();
        $detail->currentRiddleNumber = $participation->getCurrentRiddleNumber();
        $detail->totalRiddles = $participation->getTotalRiddles();
        $detail->elapsedSeconds = $participation->elapsedSeconds($this->clock->now());
        $detail->penaltySeconds = $participation->getPenalties();
        $detail->currentRiddle = null === $running ? null : $this->riddleView($running);
        $detail->foundRiddles = $this->foundRiddles($participation);

        return $detail;
    }

    /**
     * @return list<FoundRiddleView>
     */
    private function foundRiddles(Participation $participation): array
    {
        $found = [];
        foreach ($participation->getProgress() as $progress) {
            $solvedAt = $progress->getSolvedAt();
            if (null === $solvedAt) {
                continue;
            }

            $riddle = $progress->getRiddle();
            $found[] = new FoundRiddleView(
                $participation->getTreasureHunt()->numberOf($riddle),
                $riddle->getPlaceName(),
                null === $riddle->getPlaceLatitude() ? null : (float) $riddle->getPlaceLatitude(),
                null === $riddle->getPlaceLongitude() ? null : (float) $riddle->getPlaceLongitude(),
                $solvedAt,
            );
        }

        usort($found, static fn (FoundRiddleView $a, FoundRiddleView $b): int => $a->order <=> $b->order);

        return $found;
    }

    /**
     * Copies the allowed fields of the running riddle, one type at a time.
     */
    private function riddleView(RiddleProgress $progress): RiddleView
    {
        $riddle = $progress->getRiddle();

        $view = match (true) {
            $riddle instanceof FreeTextRiddle => new FreeTextRiddleView($riddle->isCaseSensitive(), $riddle->isAccentSensitive()),
            $riddle instanceof ChoiceRiddle => new ChoiceRiddleView(
                array_values(array_map(
                    // Only the id and the label: nothing tells which choice is right.
                    static fn (array $choice): array => ['id' => $choice['id'], 'label' => $choice['label']],
                    $riddle->getChoices(),
                )),
                $riddle->hasMultipleAnswers(),
            ),
            $riddle instanceof QrCodeRiddle => new QrCodeRiddleView(),
            $riddle instanceof GeoRiddle => new GeoRiddleView((int) $riddle->getRadiusMeter()),
            default => throw new \LogicException(sprintf('No view for the riddle type %s.', get_debug_type($riddle))),
        };

        $view->id = (int) $riddle->getId();
        $view->order = $riddle->getTreasureHunt()->numberOf($riddle);
        $view->question = (string) $riddle->getQuestion();
        $view->penaltySeconds = (int) $riddle->getPenaltySeconds();
        $view->timeLimitSeconds = $riddle->getTimeLimitSeconds();
        $view->placeName = $riddle->getPlaceName();
        $view->placeImagePath = $riddle->getPlaceImagePath();
        $view->placeLatitude = null === $riddle->getPlaceLatitude() ? null : (float) $riddle->getPlaceLatitude();
        $view->placeLongitude = null === $riddle->getPlaceLongitude() ? null : (float) $riddle->getPlaceLongitude();
        $view->zone = $this->zoneDrawer->around($riddle);
        $view->progress = new RiddleProgressView(
            $progress->getUnlockedAt(),
            (int) $progress->getAttemptCount(),
            (int) $progress->getPenaltySeconds(),
        );

        return $view;
    }
}

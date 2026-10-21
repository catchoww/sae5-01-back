<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\Participation;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\TreasureHunt;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class CurrentRiddleCest
{
    /** Keys that would give the answer away, whatever the riddle type. */
    private const FORBIDDEN_KEYS = ['acceptedAnswers', 'correctChoiceIds', 'expectedToken', 'latitude', 'longitude'];

    private function registerAndLogin(ApiTester $I): string
    {
        $email = sprintf('player-%s@example.com', uniqid());
        $password = 'P@ssw0rd-1234';

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => $password,
            'firstName' => 'Jean',
            'lastName' => 'Joueur',
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->sendPost('/api/login', json_encode([
            'email' => $email,
            'password' => $password,
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);

        /** @var list<string> $tokens */
        $tokens = $I->grabDataFromResponseByJsonPath('$.token');

        return $tokens[0];
    }

    /**
     * A published hunt with one riddle of each type, as the demo dataset builds them.
     */
    private function huntWithEveryRiddleType(ApiTester $I): TreasureHunt
    {
        /** @var list<TreasureHunt> $hunts */
        $hunts = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published]);

        foreach ($hunts as $hunt) {
            $types = array_map(get_class(...), $hunt->getRiddles()->toArray());
            if ([] === array_diff([FreeTextRiddle::class, ChoiceRiddle::class, QrCodeRiddle::class, GeoRiddle::class], $types)) {
                return $hunt;
            }
        }

        throw new \RuntimeException('No published hunt with every riddle type in the test dataset.');
    }

    private function joinHunt(ApiTester $I, string $token, TreasureHunt $hunt): int
    {
        $I->amBearerAuthenticated($token);
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $hunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);

        /** @var list<int> $ids */
        $ids = $I->grabDataFromResponseByJsonPath('$.id');

        return $ids[0];
    }

    /**
     * Unlocks a riddle of the given type the way the next-riddle route will: the riddle
     * starts now and the participation is in progress.
     *
     * @param class-string<Riddle> $riddleClass
     */
    private function unlockRiddle(ApiTester $I, int $participationId, string $riddleClass, bool $solved = false): Riddle
    {
        /** @var Participation $participation */
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);

        $riddle = $participation->getTreasureHunt()->getRiddles()->findFirst(
            static fn (int $key, Riddle $riddle): bool => $riddle instanceof $riddleClass,
        );
        if (null === $riddle) {
            throw new \RuntimeException(sprintf('No %s in the hunt of participation %d.', $riddleClass, $participationId));
        }

        $progress = new RiddleProgress();
        $progress->setRiddle($riddle);
        $progress->setUnlockedAt(new \DateTimeImmutable('-2 minutes'));
        $progress->setSolvedAt($solved ? new \DateTimeImmutable('-1 minute') : null);
        $participation->addProgress($progress);
        $participation->setStatus(ParticipationStatus::InProgress);

        $I->haveInRepository($progress);
        $I->flushToDatabase();

        return $riddle;
    }

    private function seeNoAnswerInResponse(ApiTester $I): void
    {
        foreach (self::FORBIDDEN_KEYS as $key) {
            $I->dontSeeResponseJsonMatchesJsonPath('$..'.$key);
        }
    }

    public function anonymousGets401(ApiTester $I): void
    {
        $I->sendGet('/api/participations/1');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function anUnknownParticipationGets404(ApiTester $I): void
    {
        $I->amBearerAuthenticated($this->registerAndLogin($I));
        $I->sendGet('/api/participations/999999');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function anotherPlayerGets403(ApiTester $I): void
    {
        $hunt = $this->huntWithEveryRiddleType($I);
        $participationId = $this->joinHunt($I, $this->registerAndLogin($I), $hunt);

        $I->amBearerAuthenticated($this->registerAndLogin($I));
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function noRiddleRunsBeforeTheFirstStart(ApiTester $I): void
    {
        $hunt = $this->huntWithEveryRiddleType($I);
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinHunt($I, $token, $hunt);

        $I->amBearerAuthenticated($token);
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            'id' => $participationId,
            'status' => 'registered',
            'startedAt' => null,
            'totalRiddles' => $hunt->getRiddles()->count(),
            'elapsedSeconds' => 0,
            'penalties' => 0,
            'currentRiddle' => null,
        ]);
    }

    public function aRiddleNotUnlockedYetIsNeverReturned(ApiTester $I): void
    {
        $hunt = $this->huntWithEveryRiddleType($I);
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinHunt($I, $token, $hunt);
        $solved = $this->unlockRiddle($I, $participationId, FreeTextRiddle::class, solved: true);

        $I->amBearerAuthenticated($token);
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['status' => 'in_progress', 'currentRiddle' => null]);

        // Re-encoded without escaping, so that accents and quotes compare as in the questions.
        $body = json_encode(json_decode($I->grabResponse(), true, 512, JSON_THROW_ON_ERROR), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        foreach ($hunt->getRiddles() as $riddle) {
            if ($riddle->getId() !== $solved->getId()) {
                $I->assertStringNotContainsString((string) $riddle->getQuestion(), $body);
            }
        }
    }

    public function aFreeTextRiddleHidesItsAcceptedAnswers(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinHunt($I, $token, $this->huntWithEveryRiddleType($I));
        /** @var FreeTextRiddle $riddle */
        $riddle = $this->unlockRiddle($I, $participationId, FreeTextRiddle::class);

        $I->amBearerAuthenticated($token);
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['currentRiddle' => [
            'id' => $riddle->getId(),
            'type' => 'free_text',
            'question' => $riddle->getQuestion(),
            'caseSensitive' => $riddle->isCaseSensitive(),
            'accentSensitive' => $riddle->isAccentSensitive(),
            'progress' => ['attemptCount' => 0, 'penaltySeconds' => 0],
        ]]);
        $this->seeNoAnswerInResponse($I);
    }

    public function aChoiceRiddleHidesItsRightChoices(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinHunt($I, $token, $this->huntWithEveryRiddleType($I));
        /** @var ChoiceRiddle $riddle */
        $riddle = $this->unlockRiddle($I, $participationId, ChoiceRiddle::class);

        $I->amBearerAuthenticated($token);
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['currentRiddle' => ['id' => $riddle->getId(), 'type' => 'choice']]);
        $this->seeNoAnswerInResponse($I);

        /** @var list<list<array<string, mixed>>> $choices */
        $choices = $I->grabDataFromResponseByJsonPath('$.currentRiddle.choices');
        $I->assertCount(\count($riddle->getChoices()), $choices[0]);
        foreach ($choices[0] as $choice) {
            $I->assertSame(['id', 'label'], array_keys($choice));
        }
    }

    public function aQrCodeRiddleHidesItsToken(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinHunt($I, $token, $this->huntWithEveryRiddleType($I));
        /** @var QrCodeRiddle $riddle */
        $riddle = $this->unlockRiddle($I, $participationId, QrCodeRiddle::class);

        $I->amBearerAuthenticated($token);
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['currentRiddle' => ['id' => $riddle->getId(), 'type' => 'qr_code']]);
        $this->seeNoAnswerInResponse($I);
        $I->dontSeeResponseContains((string) $riddle->getExpectedToken());
    }

    public function aGeoRiddleHidesItsArrivalPoint(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinHunt($I, $token, $this->huntWithEveryRiddleType($I));
        /** @var GeoRiddle $riddle */
        $riddle = $this->unlockRiddle($I, $participationId, GeoRiddle::class);

        $I->amBearerAuthenticated($token);
        $I->sendGet(sprintf('/api/participations/%d', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['currentRiddle' => [
            'id' => $riddle->getId(),
            'type' => 'geo',
            'radiusMeter' => $riddle->getRadiusMeter(),
        ]]);
        $this->seeNoAnswerInResponse($I);
    }
}

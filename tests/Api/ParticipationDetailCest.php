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

final class ParticipationDetailCest
{
    /** Keys that hold an answer: none may appear anywhere in the JSON. */
    private const array FORBIDDEN_KEYS = ['acceptedAnswers', 'correctChoiceIds', 'expectedToken', 'latitude', 'longitude'];

    public function anonymousGetsA401(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendGet('/api/participations/1');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function anUnknownParticipationGivesA404(ApiTester $I): void
    {
        $this->joinAsNewPlayer($I);
        $I->sendGet('/api/participations/999999');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function aFreeTextRiddleHidesItsAcceptedAnswers(ApiTester $I): void
    {
        [$view] = $this->playRiddleOfType($I, FreeTextRiddle::class);
        $I->assertSame('free_text', $view['type']);
        $I->assertArrayHasKey('caseSensitive', $view);
    }

    public function aChoiceRiddleHidesItsCorrectChoices(ApiTester $I): void
    {
        /** @var ChoiceRiddle $riddle */
        [$view, $riddle] = $this->playRiddleOfType($I, ChoiceRiddle::class);
        $I->assertSame('choice', $view['type']);
        $I->assertNotEmpty($view['choices']);
        foreach ($view['choices'] as $choice) {
            $I->assertSame(['id', 'label'], array_keys($choice));
        }
        $I->assertSame($riddle->hasMultipleAnswers(), $view['multipleAnswers']);
    }

    public function aQrCodeRiddleHidesItsToken(ApiTester $I): void
    {
        /** @var QrCodeRiddle $riddle */
        [$view, $riddle] = $this->playRiddleOfType($I, QrCodeRiddle::class);
        $I->assertSame('qr_code', $view['type']);
        $I->dontSeeResponseContains((string) $riddle->getExpectedToken());
    }

    public function aGeoRiddleHidesItsArrivalPoint(ApiTester $I): void
    {
        [$view] = $this->playRiddleOfType($I, GeoRiddle::class);
        $I->assertSame('geo', $view['type']);
        $I->assertArrayHasKey('radiusMeter', $view);
    }

    public function aRiddleNotUnlockedYetIsNeverReturned(ApiTester $I): void
    {
        [$participationId] = $this->joinAsNewPlayer($I);

        $I->sendGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::OK);

        $data = $this->json($I);
        $I->assertNull($data['currentRiddle']);
        $I->assertSame(0, $data['currentRiddleNumber']);
        $I->assertSame([], $data['foundRiddles']);
        $I->assertNotContains('question', $this->keysOf($data));
    }

    public function anotherPlayerGetsA403(ApiTester $I): void
    {
        [$participationId] = $this->joinAsNewPlayer($I);

        $this->signIn($I, 'joueur@test.com', 'azerty');
        $I->sendGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    /**
     * Joins a hunt as a new player, starts its riddle of the given type, reads the participation
     * and checks that no answer key is in it.
     *
     * @param class-string<Riddle> $riddleClass
     *
     * @return array{0: array<string, mixed>, 1: Riddle}
     */
    private function playRiddleOfType(ApiTester $I, string $riddleClass): array
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $riddle = $hunt->getRiddles()->filter(static fn (Riddle $r): bool => $r instanceof $riddleClass)->first();
        $I->assertInstanceOf($riddleClass, $riddle);

        // "Start the next riddle" (#49) does not exist yet: the progress is written directly.
        $participation = $I->grabEntityFromRepository(Participation::class, ['id' => $participationId]);
        $progress = new RiddleProgress()
            ->setRiddle($riddle)
            ->setUnlockedAt(new \DateTimeImmutable('-2 minutes'));
        $participation->addProgress($progress);
        $participation->setStatus(ParticipationStatus::InProgress)->setStartedAt(new \DateTimeImmutable('-2 minutes'));
        $I->haveInRepository($progress);

        $I->sendGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::OK);

        $data = $this->json($I);
        $I->assertSame($riddle->getId(), $data['currentRiddle']['id']);
        $I->assertSame(['unlockedAt', 'attemptCount', 'penaltySeconds'], array_keys($data['currentRiddle']['progress']));
        foreach (self::FORBIDDEN_KEYS as $key) {
            $I->assertNotContains($key, $this->keysOf($data), "The key \"$key\" must never be sent.");
        }

        return [$data['currentRiddle'], $riddle];
    }

    /**
     * @return array{0: int, 1: TreasureHunt}
     */
    private function joinAsNewPlayer(ApiTester $I): array
    {
        $email = sprintf('player-%s@example.com', uniqid());
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => 'P@ssw0rd-1234',
            'firstName' => 'Anne',
            'lastName' => 'Bonny',
        ], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $this->signIn($I, $email, 'P@ssw0rd-1234');

        $hunt = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published])[0];
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $hunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);

        return [(int) $I->grabDataFromResponseByJsonPath('$.id')[0], $hunt];
    }

    private function signIn(ApiTester $I, string $email, string $password): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => $password], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);
    }

    /**
     * @return array<string, mixed>
     */
    private function json(ApiTester $I): array
    {
        return json_decode($I->grabResponse(), true, flags: \JSON_THROW_ON_ERROR);
    }

    /**
     * Every key of a decoded JSON document, at any depth.
     *
     * @return list<string>
     */
    private function keysOf(mixed $data): array
    {
        if (!\is_array($data)) {
            return [];
        }

        $keys = [];
        foreach ($data as $key => $value) {
            if (\is_string($key)) {
                $keys[] = $key;
            }
            array_push($keys, ...$this->keysOf($value));
        }

        return $keys;
    }
}

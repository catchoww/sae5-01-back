<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Answer\GeoAnswerChecker;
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

    public function theRunningHalteSendsAZoneAroundItsPlace(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $hunt->getRiddles()->getValues()[0]->setPlaceLatitude('49.2433117')->setPlaceLongitude('4.0623589');
        $I->flushToDatabase();

        $opened = $this->openNextRiddle($I, $participationId);
        $I->sendGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::OK);
        $zone = $this->json($I)['currentRiddle']['zone'];

        $I->assertSame(['centerLatitude', 'centerLongitude', 'radiusMeter'], array_keys($zone));
        $distance = GeoAnswerChecker::distanceInMeters(49.2433117, 4.0623589, $zone['centerLatitude'], $zone['centerLongitude']);
        $I->assertLessThan($zone['radiusMeter'], $distance, 'The place must lie inside the zone.');
        $I->assertGreaterThan(0.25 * $zone['radiusMeter'], $distance, 'The place must lie away from the center.');
        $I->assertSame($opened['currentRiddle']['zone'], $zone, 'The zone must not move from one request to the next.');
    }

    public function aRunningHalteWithoutPlaceHasNoZone(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $hunt->getRiddles()->getValues()[0]->setPlaceLatitude(null)->setPlaceLongitude(null);
        $I->flushToDatabase();

        $opened = $this->openNextRiddle($I, $participationId);

        $I->assertNull($opened['currentRiddle']['zone']);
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

    public function afterTwoRightAnswersBothRiddlesAreFoundWithTheirPlace(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $riddles = $hunt->getRiddles()->getValues();
        $riddles[0]->setPlaceName('Bibliothèque universitaire')->setPlaceLatitude('49.2433000')->setPlaceLongitude('4.0623000');
        $riddles[1]->setPlaceName('Hall du bâtiment 3')->setPlaceLatitude(null)->setPlaceLongitude(null);
        $I->flushToDatabase();

        foreach ([$riddles[0], $riddles[1]] as $riddle) {
            $this->openNextRiddle($I, $participationId);
            $this->answer($I, $participationId, $this->rightAnswer($riddle));
            $I->assertTrue($this->json($I)['correct']);
        }
        $opened = $this->openNextRiddle($I, $participationId);

        $I->sendGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::OK);
        $data = $this->json($I);

        $I->assertSame($riddles[2]->getId(), $data['currentRiddle']['id']);
        $I->assertSame([1, 2], array_column($data['foundRiddles'], 'order'));
        foreach ($data['foundRiddles'] as $found) {
            $I->assertSame(['order', 'placeName', 'placeLatitude', 'placeLongitude', 'solvedAt'], array_keys($found));
        }

        [$first, $second] = $data['foundRiddles'];
        $I->assertSame('Bibliothèque universitaire', $first['placeName']);
        $I->assertSame(49.2433, $first['placeLatitude']);
        $I->assertSame(4.0623, $first['placeLongitude']);
        $I->assertSame('Hall du bâtiment 3', $second['placeName']);
        $I->assertNull($second['placeLatitude']);
        $I->assertNull($second['placeLongitude']);

        $I->assertSame($data['foundRiddles'], $opened['foundRiddles']);
        foreach (self::FORBIDDEN_KEYS as $key) {
            $I->assertNotContains($key, $this->keysOf($data), "The key \"$key\" must never be sent.");
        }
    }

    public function theRunningHalteNeverSendsItsPlace(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $hunt->getRiddles()->getValues()[0]->setPlaceLatitude('49.2433117')->setPlaceLongitude('4.0623589');
        $I->flushToDatabase();

        $this->openNextRiddle($I, $participationId);
        $responses = [$I->grabResponse()];
        $I->sendGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::OK);
        $responses[] = $I->grabResponse();

        foreach ($responses as $response) {
            $running = json_decode($response, true, flags: \JSON_THROW_ON_ERROR)['currentRiddle'];
            $I->assertArrayNotHasKey('placeLatitude', $running);
            $I->assertArrayNotHasKey('placeLongitude', $running);
            $I->assertStringNotContainsString('49.2433117', $response);
            $I->assertStringNotContainsString('4.0623589', $response);
        }
    }

    public function theRiddlesAreNumberedFromOneDespiteGapsInTheirOrder(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $riddles = $hunt->getRiddles()->getValues();
        foreach ($riddles as $index => $riddle) {
            $riddle->setOrderInHunt(10 * ($index + 1));
        }
        $I->flushToDatabase();

        $this->openNextRiddle($I, $participationId);
        $this->answer($I, $participationId, $this->rightAnswer($riddles[0]));
        $data = $this->openNextRiddle($I, $participationId);

        $I->assertSame(2, $data['currentRiddleNumber']);
        $I->assertSame(2, $data['currentRiddle']['order']);
        $I->assertSame([1], array_column($data['foundRiddles'], 'order'));

        $I->sendGet('/api/me/participations');
        $I->seeResponseCodeIs(HttpCode::OK);
        $mine = array_filter($this->json($I), static fn (array $participation): bool => $participationId === $participation['id']);
        $I->assertSame(2, reset($mine)['currentRiddleNumber']);
    }

    public function threeRiddlesOpenedCostNoMoreQueriesThanOne(ApiTester $I): void
    {
        [$participationId, $hunt] = $this->joinAsNewPlayer($I);
        $riddles = $hunt->getRiddles()->getValues();

        $this->openNextRiddle($I, $participationId);
        $afterOne = $I->countQueriesOfGet('/api/participations/'.$participationId);

        foreach ([$riddles[0], $riddles[1]] as $riddle) {
            $this->answer($I, $participationId, $this->rightAnswer($riddle));
            $this->openNextRiddle($I, $participationId);
        }
        $afterThree = $I->countQueriesOfGet('/api/participations/'.$participationId);
        $I->seeResponseCodeIs(HttpCode::OK);

        $I->assertSame($afterOne, $afterThree);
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
     * @return array<string, mixed>
     */
    private function openNextRiddle(ApiTester $I, int $participationId): array
    {
        $I->sendPost(sprintf('/api/participations/%d/next-riddle', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);

        return $this->json($I);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function answer(ApiTester $I, int $participationId, array $body): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost(sprintf('/api/participations/%d/answers', $participationId), json_encode($body, \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    /**
     * @return array<string, mixed>
     */
    private function rightAnswer(Riddle $riddle): array
    {
        return match (true) {
            $riddle instanceof ChoiceRiddle => ['choiceIds' => $riddle->getCorrectChoiceIds()],
            $riddle instanceof FreeTextRiddle => ['text' => $riddle->getAcceptedAnswers()[0]],
            $riddle instanceof QrCodeRiddle => ['token' => $riddle->getExpectedToken()],
            $riddle instanceof GeoRiddle => ['latitude' => (float) $riddle->getLatitude(), 'longitude' => (float) $riddle->getLongitude()],
            default => throw new \LogicException('Unknown riddle type.'),
        };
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

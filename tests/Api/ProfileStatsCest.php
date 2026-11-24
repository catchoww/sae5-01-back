<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\DemoHuntFixtures;
use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Factory\UserFactory;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class ProfileStatsCest
{
    private const string PASSWORD = 'P@ssw0rd-1234';

    /**
     * Two riddles solved in a hunt not finished yet: no seal, no place and no time with them.
     *
     * @throws \JsonException
     */
    public function theRiddlesOfAHuntNotFinishedCountAlone(ApiTester $I): void
    {
        $this->signInAsNewPlayer($I);
        $this->playTheDemoHunt($I, 2);

        $I->assertSame(
            ['sealCount' => 0, 'riddlesSolved' => 2, 'bestRank' => null, 'totalTimeSeconds' => 0],
            $this->stats($I),
        );
    }

    /**
     * @throws \JsonException
     */
    public function aNewPlayerHasNoStats(ApiTester $I): void
    {
        $this->signInAsNewPlayer($I);

        $I->assertSame(
            ['sealCount' => 0, 'riddlesSolved' => 0, 'bestRank' => null, 'totalTimeSeconds' => 0],
            $this->stats($I),
        );
    }

    /**
     * @throws \JsonException
     */
    public function finishingAHuntFillsTheStats(ApiTester $I): void
    {
        $this->signInAsNewPlayer($I);
        $participationId = $this->playTheDemoHunt($I);

        $I->clearEntityManager();
        $totalTime = $I->grabFromRepository(Participation::class, 'totalTimeSeconds', ['id' => $participationId]);

        $I->assertSame(
            ['sealCount' => 1, 'riddlesSolved' => 4, 'bestRank' => 1, 'totalTimeSeconds' => $totalTime],
            $this->stats($I),
        );
    }

    /**
     * Tom Garnier finished the first demo hunt fifth of the players, but two crews are faster.
     *
     * @throws \JsonException
     */
    public function aFasterCrewDoesNotPushThePlayerDown(ApiTester $I): void
    {
        /** @var User $tom */
        $tom = $I->grabEntityFromRepository(User::class, ['firstName' => 'Tom', 'lastName' => 'Garnier']);
        $this->signIn($I, (string) $tom->getEmail(), UserFactory::DEFAULT_PASSWORD);

        $huntId = $I->grabFromRepository(TreasureHunt::class, 'id', ['name' => 'Le secret de Barbe-Noire']);
        $I->sendGet(\sprintf('/api/treasure_hunts/%d/leaderboard', $huntId));
        $I->seeResponseCodeIs(HttpCode::OK);
        /** @var list<array<string, mixed>> $lines */
        $lines = $I->grabDataFromResponseByJsonPath('$.lines[*]');
        $ownLine = array_values(array_filter($lines, static fn (array $line): bool => true === $line['mine'] && isset($line['participationId'])));
        $I->assertSame(7, $ownLine[0]['rank']);

        $I->assertSame(5, $this->stats($I)['bestRank']);
    }

    /**
     * @return array{sealCount: mixed, riddlesSolved: mixed, bestRank: mixed, totalTimeSeconds: mixed}
     *
     * @throws \JsonException
     */
    private function stats(ApiTester $I): array
    {
        $I->sendGet('/api/me');
        $I->seeResponseCodeIs(HttpCode::OK);
        /** @var array<string, mixed> $profile */
        $profile = json_decode($I->grabResponse(), true, flags: \JSON_THROW_ON_ERROR);
        $I->assertArrayHasKey('bestRank', $profile);

        return [
            'sealCount' => $profile['sealCount'],
            'riddlesSolved' => $profile['riddlesSolved'],
            'bestRank' => $profile['bestRank'],
            'totalTimeSeconds' => $profile['totalTimeSeconds'],
        ];
    }

    /**
     * Joins the demo hunt and answers each riddle right, with the answers of the README.
     *
     * @param int $riddles the riddles played, from the first one: all four by default
     *
     * @throws \JsonException
     */
    private function playTheDemoHunt(ApiTester $I, int $riddles = 4): int
    {
        $huntId = $I->grabFromRepository(TreasureHunt::class, 'id', ['name' => DemoHuntFixtures::NAME]);
        $I->sendPost(\sprintf('/api/treasure_hunts/%d/participations', $huntId), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $participationId = (int) $I->grabDataFromResponseByJsonPath('$.id')[0];

        $answers = [
            ['text' => 'reims'],
            ['choiceIds' => ['c']],
            ['token' => DemoHuntFixtures::QR_CODE_TOKEN],
            ['latitude' => (float) DemoHuntFixtures::ROOM_LATITUDE, 'longitude' => (float) DemoHuntFixtures::ROOM_LONGITUDE],
        ];
        foreach (\array_slice($answers, 0, $riddles) as $answer) {
            $I->sendPost(\sprintf('/api/participations/%d/next-riddle', $participationId));
            $I->sendPost(\sprintf('/api/participations/%d/answers', $participationId), json_encode($answer, \JSON_THROW_ON_ERROR));
            $I->seeResponseContainsJson(['correct' => true]);
        }

        return $participationId;
    }

    /**
     * @throws \JsonException
     */
    private function signInAsNewPlayer(ApiTester $I): void
    {
        $email = \sprintf('player-%s@example.com', uniqid());
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => self::PASSWORD,
            'firstName' => 'Mary',
            'lastName' => 'Read',
        ], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $this->signIn($I, $email, self::PASSWORD);
    }

    /**
     * @throws \JsonException
     */
    private function signIn(ApiTester $I, string $email, string $password): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => $password], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\DataFixtures\DemoHuntFixtures;
use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class DemoHuntCest
{
    /**
     * @throws \JsonException
     */
    public function theDemoHuntCanBePlayedToTheEnd(ApiTester $I): void
    {
        $this->signInAsNewPlayer($I);
        $huntId = $I->grabFromRepository(TreasureHunt::class, 'id', ['name' => DemoHuntFixtures::NAME]);

        $I->sendPost(\sprintf('/api/treasure_hunts/%d/participations', $huntId), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $participationId = (int) $I->grabDataFromResponseByJsonPath('$.id')[0];

        // The answers of the README, in hunt order.
        $answers = [
            ['text' => '  reims '],
            ['choiceIds' => ['c']],
            ['token' => DemoHuntFixtures::QR_CODE_TOKEN],
            ['latitude' => (float) DemoHuntFixtures::ROOM_LATITUDE, 'longitude' => (float) DemoHuntFixtures::ROOM_LONGITUDE],
        ];
        foreach ($answers as $index => $answer) {
            $I->sendPost(\sprintf('/api/participations/%d/next-riddle', $participationId));
            $I->seeResponseCodeIs(HttpCode::OK);

            $I->sendPost(\sprintf('/api/participations/%d/answers', $participationId), json_encode($answer, \JSON_THROW_ON_ERROR));
            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContainsJson(['correct' => true, 'finished' => \count($answers) - 1 === $index]);
        }
    }

    public function theDemoPlayerHasNotJoinedIt(ApiTester $I): void
    {
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => DemoHuntFixtures::NAME]);
        $player = $I->grabEntityFromRepository(User::class, ['email' => 'joueur@test.com']);

        $I->dontSeeInRepository(Participation::class, ['treasureHunt' => $hunt, 'participant' => $player]);
    }

    public function theOtherHuntsKeepTheirNames(ApiTester $I): void
    {
        foreach (['Le secret de Barbe-Noire', 'La carte du vieux phare', 'La carte du galion englouti'] as $name) {
            $I->seeInRepository(TreasureHunt::class, ['name' => $name]);
        }
    }

    /**
     * @throws \JsonException
     * @throws \Exception
     */
    private function signInAsNewPlayer(ApiTester $I): void
    {
        $email = \sprintf('player-%s@example.com', uniqid());
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => 'P@ssw0rd-1234',
            'firstName' => 'Jack',
            'lastName' => 'Rackham',
        ], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => 'P@ssw0rd-1234'], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);
    }
}

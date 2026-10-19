<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class ParticipationCest
{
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

        return $this->login($I, $email, $password);
    }

    private function login(ApiTester $I, string $email, string $password): string
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/login', json_encode([
            'email' => $email,
            'password' => $password,
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);

        /** @var list<string> $tokens */
        $tokens = $I->grabDataFromResponseByJsonPath('$.token');

        return $tokens[0];
    }

    public function joinAnonymousReturns401(ApiTester $I): void
    {
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost('/api/treasure_hunts/1/participations', '{}');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function joinHuntAndJoinTwiceReturns409(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $I->amBearerAuthenticated($token);

        /** @var list<TreasureHunt> $publishedHunts */
        $publishedHunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'status' => TreasureHuntStatus::Published,
        ]);
        $publishedHunt = $publishedHunts[0];

        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $publishedHunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseIsJson();
        $I->seeResponseContainsJson([
            'status' => 'registered',
        ]);

        // Join twice -> 409 Conflict
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $publishedHunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function joinOwnTeamHuntReturns403(ApiTester $I): void
    {
        $token = $this->login($I, 'createur1@test.com', 'password');
        $I->amBearerAuthenticated($token);

        /** @var User $creator */
        $creator = $I->grabEntityFromRepository(User::class, [
            'email' => 'createur1@test.com',
        ]);

        /** @var list<TreasureHunt> $ownPublishedHunts */
        $ownPublishedHunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'creator' => $creator,
            'status' => TreasureHuntStatus::Published,
        ]);
        $ownHunt = $ownPublishedHunts[0];

        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $ownHunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function joinDraftHuntReturns404(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $I->amBearerAuthenticated($token);

        /** @var list<TreasureHunt> $draftHunts */
        $draftHunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'status' => TreasureHuntStatus::Draft,
        ]);
        $draftHunt = $draftHunts[0];

        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $draftHunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function anotherPlayersParticipationsNeverAppearInMeParticipations(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $I->amBearerAuthenticated($token);

        $I->sendGet('/api/me/participations');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            'totalItems' => 0,
        ]);

        /** @var list<TreasureHunt> $publishedHunts */
        $publishedHunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'status' => TreasureHuntStatus::Published,
        ]);
        $publishedHunt = $publishedHunts[0];

        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $publishedHunt->getId()), '{}');
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->sendGet('/api/me/participations');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson([
            'totalItems' => 1,
        ]);
    }
}

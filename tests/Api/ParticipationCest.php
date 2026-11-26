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

    /**
     * @return array{id: int, name: string}
     */
    private function createCrew(ApiTester $I, string $token): array
    {
        $I->amBearerAuthenticated($token);
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost('/api/crews', json_encode(['name' => 'Les Testeurs '.uniqid()], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        /** @var array{id: int, name: string} $crew */
        $crew = json_decode($I->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        return $crew;
    }

    private function publishedHuntId(ApiTester $I): int
    {
        /** @var list<TreasureHunt> $publishedHunts */
        $publishedHunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'status' => TreasureHuntStatus::Published,
        ]);

        return $publishedHunts[0]->getId();
    }

    /**
     * @param array{crewId?: int} $body
     */
    private function joinHunt(ApiTester $I, string $token, int $huntId, array $body = []): void
    {
        $I->amBearerAuthenticated($token);
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost(sprintf('/api/treasure_hunts/%d/participations', $huntId), json_encode((object) $body, JSON_THROW_ON_ERROR));
    }

    private function joinedParticipationId(ApiTester $I, string $token): int
    {
        $this->joinHunt($I, $token, $this->publishedHuntId($I));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        /** @var list<int> $ids */
        $ids = $I->grabDataFromResponseByJsonPath('$.id');

        return $ids[0];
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
            'crew' => null,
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

    public function threeParticipationsCostNoMoreQueriesThanOne(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        /** @var list<TreasureHunt> $publishedHunts */
        $publishedHunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'status' => TreasureHuntStatus::Published,
        ]);

        $queries = [];
        foreach (\array_slice($publishedHunts, 0, 3) as $hunt) {
            $this->joinHunt($I, $token, $hunt->getId());
            $I->seeResponseCodeIs(HttpCode::CREATED);
            // A riddle opened, so that the progress and its riddle are read too.
            $I->sendPost(sprintf('/api/participations/%d/next-riddle', $I->grabDataFromResponseByJsonPath('$.id')[0]));
            $I->seeResponseCodeIs(HttpCode::OK);

            $queries[] = $I->countQueriesOfGet('/api/me/participations');
        }

        $I->seeResponseContainsJson(['totalItems' => 3]);
        $I->assertSame(array_fill(0, 3, $queries[0]), $queries);
    }

    public function joinWithOwnCrewKeepsTheCrewAfterLeavingIt(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $crew = $this->createCrew($I, $token);

        $this->joinHunt($I, $token, $this->publishedHuntId($I), ['crewId' => $crew['id']]);
        $I->seeResponseCodeIs(HttpCode::CREATED);
        $I->seeResponseContainsJson(['crew' => ['id' => $crew['id'], 'name' => $crew['name']]]);
        $I->dontSeeResponseContains('joinCode');

        $I->sendDelete(sprintf('/api/crews/%d/members/me', $crew['id']));
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);

        $I->sendGet('/api/me/participations');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['crew' => ['id' => $crew['id'], 'name' => $crew['name']]]);
    }

    public function joinWithACrewOfOthersReturns403(ApiTester $I): void
    {
        $crew = $this->createCrew($I, $this->registerAndLogin($I));
        $token = $this->registerAndLogin($I);

        $this->joinHunt($I, $token, $this->publishedHuntId($I), ['crewId' => $crew['id']]);
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $this->joinHunt($I, $token, $this->publishedHuntId($I), ['crewId' => 999999]);
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->sendGet('/api/me/participations');
        $I->seeResponseContainsJson(['totalItems' => 0]);
    }

    public function joinAgainWithAnotherCrewReturns409(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $firstCrew = $this->createCrew($I, $token);
        $secondCrew = $this->createCrew($I, $token);
        $huntId = $this->publishedHuntId($I);

        $this->joinHunt($I, $token, $huntId, ['crewId' => $firstCrew['id']]);
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $this->joinHunt($I, $token, $huntId, ['crewId' => $secondCrew['id']]);
        $I->seeResponseCodeIs(HttpCode::CONFLICT);

        $this->joinHunt($I, $token, $huntId);
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function abandonThenAbandonAgainReturns409(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $participationId = $this->joinedParticipationId($I, $token);

        $I->sendPost(sprintf('/api/participations/%d/abandon', $participationId));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $participationId, 'status' => 'abandoned']);

        $I->sendPost(sprintf('/api/participations/%d/abandon', $participationId));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);

        $this->joinHunt($I, $token, $this->publishedHuntId($I));
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function abandonByAnotherPlayerReturns403(ApiTester $I): void
    {
        $participationId = $this->joinedParticipationId($I, $this->registerAndLogin($I));

        $I->amBearerAuthenticated($this->registerAndLogin($I));
        $I->sendPost(sprintf('/api/participations/%d/abandon', $participationId));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->sendPost('/api/participations/999999/abandon');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function abandonAnonymousReturns401(ApiTester $I): void
    {
        $I->sendPost('/api/participations/1/abandon');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }
}

<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class PublishedHuntsCest
{
    private const array HUNT_FIELDS = [
        'id', 'name', 'description', 'area', 'difficulty', 'emblem', 'emblemImageUrl', 'publishedAt', 'stats', 'participationStatus',
    ];
    private const array STATS_FIELDS = ['riddlesCount', 'players', 'finishers', 'record'];

    public function anonymousGetsA401(ApiTester $I): void
    {
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendGet('/api/treasure_hunts');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function aDraftIsNeitherListedNorReadable(ApiTester $I): void
    {
        $this->signIn($I, 'joueur@test.com', 'azerty');
        $published = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published]);
        $draft = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Draft])[0];

        $I->sendGet('/api/treasure_hunts');
        $I->seeResponseCodeIs(HttpCode::OK);
        $ids = $I->grabDataFromResponseByJsonPath('$[*].id');
        $I->assertCount(\count($published), $ids);
        $I->assertNotContains($draft->getId(), $ids);

        $I->sendGet('/api/treasure_hunts/'.$draft->getId());
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function thePayloadHasNoRiddleField(ApiTester $I): void
    {
        $this->signIn($I, 'joueur@test.com', 'azerty');

        $I->sendGet('/api/treasure_hunts');
        $I->seeResponseCodeIs(HttpCode::OK);

        $hunts = json_decode($I->grabResponse(), true, flags: \JSON_THROW_ON_ERROR);
        $I->assertNotEmpty($hunts);
        foreach ($hunts as $hunt) {
            $I->assertSame(self::HUNT_FIELDS, array_keys($hunt));
            $I->assertSame(self::STATS_FIELDS, array_keys($hunt['stats']));
        }
    }

    public function theStatsMatchTheFixtures(ApiTester $I): void
    {
        $this->signIn($I, 'joueur@test.com', 'azerty');
        $player = $I->grabEntityFromRepository(User::class, ['email' => 'joueur@test.com']);
        // The player finished two hunts: the first one is enough.
        $hunt = $I->grabEntitiesFromRepository(Participation::class, [
            'participant' => $player,
            'status' => ParticipationStatus::Finished,
        ])[0]->getTreasureHunt();

        $finished = $hunt->getParticipations()->filter(
            static fn (Participation $p): bool => ParticipationStatus::Finished === $p->getStatus(),
        );
        $times = array_filter($finished->map(static fn (Participation $p): ?int => $p->getTotalTimeSeconds())->toArray());

        $I->sendGet('/api/treasure_hunts/'.$hunt->getId());
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $hunt->getId(), 'participationStatus' => 'finished']);
        $I->assertSame([
            'riddlesCount' => $hunt->getRiddles()->count(),
            'players' => $hunt->getParticipations()->count(),
            'finishers' => $finished->count(),
            'record' => [] === $times ? null : min($times),
        ], $I->grabDataFromResponseByJsonPath('$.stats')[0]);
    }

    public function theAreaDifficultyAndEmblemMatchTheHunt(ApiTester $I): void
    {
        $this->signIn($I, 'joueur@test.com', 'azerty');
        $hunts = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published]);
        $I->assertNotEmpty($hunts);

        foreach ($hunts as $hunt) {
            $I->sendGet('/api/treasure_hunts/'.$hunt->getId());
            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeResponseContainsJson([
                'area' => $hunt->getArea(),
                'difficulty' => $hunt->getDifficulty()->value,
                'emblem' => $hunt->getEmblem()->value,
            ]);
        }
    }

    public function theEmblemImageUrlIsNullUntilAnImageIsUploaded(ApiTester $I): void
    {
        $this->signIn($I, 'joueur@test.com', 'azerty');
        $huntId = $I->grabEntitiesFromRepository(TreasureHunt::class, ['status' => TreasureHuntStatus::Published])[0]->getId();

        $I->sendGet('/api/treasure_hunts/'.$huntId);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $huntId, 'emblemImageUrl' => null]);

        $I->clearEntityManager();
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['id' => $huntId]);
        $hunt->setEmblemImagePath('/creator/uploads/emblems/0f3a9c.png');
        $I->haveInRepository($hunt);

        $I->sendGet('/api/treasure_hunts/'.$huntId);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $huntId, 'emblemImageUrl' => '/creator/uploads/emblems/0f3a9c.png']);
    }

    public function huntsOfTheOwnTeamAreLeftOut(ApiTester $I): void
    {
        $this->signIn($I, 'createur1@test.com', 'password');
        $designer = $I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']);
        $ownHunts = [];
        foreach ($designer->getTeams() as $team) {
            foreach ($team->getTreasureHunts() as $hunt) {
                $ownHunts[] = $hunt;
            }
        }
        $I->assertNotEmpty($ownHunts);

        $I->sendGet('/api/treasure_hunts');
        $I->seeResponseCodeIs(HttpCode::OK);
        $ids = $I->grabDataFromResponseByJsonPath('$[*].id');
        foreach ($ownHunts as $hunt) {
            $I->assertNotContains($hunt->getId(), $ids);
        }

        $I->sendGet('/api/treasure_hunts/'.$ownHunts[0]->getId());
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    private function signIn(ApiTester $I, string $email, string $password): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => $password], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);
    }
}

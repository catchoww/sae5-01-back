<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\Crew;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class CrewCest
{
    private const JOIN_CODE_PATTERN = '/^[ABCDEFGHJKLMNPQRSTUVWXYZ23456789]{8}$/';

    private function registerAndLogin(ApiTester $I, string $lastName = 'Joueur'): string
    {
        $email = sprintf('player-%s@example.com', uniqid());
        $password = 'P@ssw0rd-1234';

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => $password,
            'firstName' => 'Jean',
            'lastName' => $lastName,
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
     * @return array{id: int, joinCode: string}
     */
    private function createCrew(ApiTester $I, string $token, string $name): array
    {
        $I->amBearerAuthenticated($token);
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost('/api/crews', json_encode(['name' => $name], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        /** @var array{id: int, joinCode: string} $crew */
        $crew = json_decode($I->grabResponse(), true, 512, JSON_THROW_ON_ERROR);

        return $crew;
    }

    private function joinCrew(ApiTester $I, string $token, string $code): void
    {
        $I->amBearerAuthenticated($token);
        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost('/api/crews/join', json_encode(['code' => $code], JSON_THROW_ON_ERROR));
    }

    private function crewName(): string
    {
        return 'Les Testeurs '.uniqid();
    }

    public function anonymousGets401(ApiTester $I): void
    {
        $I->sendGet('/api/me/crews');
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);

        $I->haveHttpHeader('Content-Type', 'application/ld+json');
        $I->sendPost('/api/crews', json_encode(['name' => $this->crewName()], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function createCrewMakesTheCreatorItsFirstMember(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I, 'Matelot');
        $name = $this->crewName();

        $crew = $this->createCrew($I, $token, $name);

        $I->assertMatchesRegularExpression(self::JOIN_CODE_PATTERN, $crew['joinCode']);
        $I->seeResponseContainsJson([
            'name' => $name,
            'members' => [['firstName' => 'Jean', 'lastNameInitial' => 'M']],
        ]);
        $I->dontSeeResponseContains('Matelot');
        $I->dontSeeResponseContains('@example.com');
    }

    public function takenNameReturns422(ApiTester $I): void
    {
        $token = $this->registerAndLogin($I);
        $name = $this->crewName();
        $this->createCrew($I, $token, $name);

        $I->sendPost('/api/crews', json_encode(['name' => $name], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContainsJson([
            'violations' => [['propertyPath' => 'name', 'message' => "Ce nom d'équipage est déjà pris."]],
        ]);
    }

    public function blankOrTooLongNameReturns422(ApiTester $I): void
    {
        $I->amBearerAuthenticated($this->registerAndLogin($I));
        $I->haveHttpHeader('Content-Type', 'application/ld+json');

        $I->sendPost('/api/crews', json_encode(['name' => '   '], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);

        $I->sendPost('/api/crews', json_encode(['name' => str_repeat('a', 51)], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
    }

    public function joinWithTheCodeThenJoinTwiceReturns409(ApiTester $I): void
    {
        $captain = $this->registerAndLogin($I, 'Capitaine');
        $crew = $this->createCrew($I, $captain, $this->crewName());
        $sailor = $this->registerAndLogin($I);

        $this->joinCrew($I, $sailor, strtolower($crew['joinCode']));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $crew['id'], 'joinCode' => $crew['joinCode']]);
        $I->assertCount(2, $I->grabDataFromResponseByJsonPath('$.members[*]'));

        $I->sendGet('/api/me/crews');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['id' => $crew['id']]);
        $I->dontSeeResponseContains('Capitaine');
        $I->dontSeeResponseContains('@example.com');

        $this->joinCrew($I, $sailor, $crew['joinCode']);
        $I->seeResponseCodeIs(HttpCode::CONFLICT);
    }

    public function unknownCodeReturns404(ApiTester $I): void
    {
        $this->joinCrew($I, $this->registerAndLogin($I), 'ZZZZZZZZ');
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function nonMemberGets403WithoutTheCode(ApiTester $I): void
    {
        $crew = $this->createCrew($I, $this->registerAndLogin($I), $this->crewName());

        $I->amBearerAuthenticated($this->registerAndLogin($I));
        $I->sendGet(sprintf('/api/crews/%d', $crew['id']));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->dontSeeResponseContains($crew['joinCode']);
    }

    public function leaveKeepsTheCrewEvenEmpty(ApiTester $I): void
    {
        $captain = $this->registerAndLogin($I);
        $crew = $this->createCrew($I, $captain, $this->crewName());
        $sailor = $this->registerAndLogin($I);
        $this->joinCrew($I, $sailor, $crew['joinCode']);

        $I->sendDelete(sprintf('/api/crews/%d/members/me', $crew['id']));
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);

        $I->sendGet(sprintf('/api/crews/%d', $crew['id']));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->sendDelete(sprintf('/api/crews/%d/members/me', $crew['id']));
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);

        $I->amBearerAuthenticated($captain);
        $I->sendDelete(sprintf('/api/crews/%d/members/me', $crew['id']));
        $I->seeResponseCodeIs(HttpCode::NO_CONTENT);
        $I->seeInRepository(Crew::class, ['id' => $crew['id']]);
    }
}

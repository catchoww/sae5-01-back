<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Entity\User;
use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

/**
 * PATCH /api/me is a merge patch: the name that is not sent stays as it is.
 */
final class ProfileCest
{
    private const string MERGE_PATCH = 'application/merge-patch+json';

    public function anonymousGetsA401(ApiTester $I): void
    {
        $I->haveHttpHeader('Content-Type', self::MERGE_PATCH);
        $I->sendPatch('/api/me', json_encode(['firstName' => 'Lucy'], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
    }

    public function theFirstNameAloneKeepsTheLastName(ApiTester $I): void
    {
        $email = $this->registerAndSignIn($I);

        $this->rename($I, ['firstName' => 'Lucy']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['firstName' => 'Lucy', 'lastName' => 'Bonny', 'email' => $email]);
        $this->seeNamesInDatabase($I, $email, 'Lucy', 'Bonny');
    }

    public function theLastNameAloneKeepsTheFirstName(ApiTester $I): void
    {
        $email = $this->registerAndSignIn($I);

        $this->rename($I, ['lastName' => 'Read']);
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseContainsJson(['firstName' => 'Anne', 'lastName' => 'Read']);
        $this->seeNamesInDatabase($I, $email, 'Anne', 'Read');
    }

    public function aBlankNameGivesA422AndChangesNothing(ApiTester $I): void
    {
        $email = $this->registerAndSignIn($I);

        $this->rename($I, ['lastName' => '   ']);
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContainsJson(['violations' => [['propertyPath' => 'lastName', 'message' => 'Indique ton nom.']]]);
        $this->seeNamesInDatabase($I, $email, 'Anne', 'Bonny');
    }

    public function aTooLongNameGivesAFrenchMessage(ApiTester $I): void
    {
        $email = $this->registerAndSignIn($I);

        $this->rename($I, ['firstName' => str_repeat('a', 81)]);
        $I->seeResponseCodeIs(HttpCode::UNPROCESSABLE_ENTITY);
        $I->seeResponseContainsJson(['violations' => [['propertyPath' => 'firstName', 'message' => 'Le prénom fait au plus 80 caractères.']]]);
        $this->seeNamesInDatabase($I, $email, 'Anne', 'Bonny');
    }

    public function plainJsonGivesA415(ApiTester $I): void
    {
        $this->registerAndSignIn($I);

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPatch('/api/me', json_encode(['firstName' => 'Lucy'], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::UNSUPPORTED_MEDIA_TYPE);
    }

    /**
     * @param array<string, string> $names
     */
    private function rename(ApiTester $I, array $names): void
    {
        $I->haveHttpHeader('Content-Type', self::MERGE_PATCH);
        $I->sendPatch('/api/me', json_encode($names, \JSON_THROW_ON_ERROR));
    }

    private function seeNamesInDatabase(ApiTester $I, string $email, string $firstName, string $lastName): void
    {
        $I->clearEntityManager();
        $I->seeInRepository(User::class, ['email' => $email, 'firstName' => $firstName, 'lastName' => $lastName]);
    }

    private function registerAndSignIn(ApiTester $I): string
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

        $I->haveHttpHeader('Accept', 'application/json');
        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => 'P@ssw0rd-1234'], \JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->amBearerAuthenticated($I->grabDataFromResponseByJsonPath('$.token')[0]);

        return $email;
    }
}

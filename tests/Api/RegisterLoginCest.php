<?php

declare(strict_types=1);

namespace App\Tests\Api;

use App\Tests\Support\ApiTester;
use Codeception\Util\HttpCode;

final class RegisterLoginCest
{
    public function registerThenLoginReturnsAToken(ApiTester $I): void
    {
        $email = sprintf('codeception-%s@example.com', uniqid());
        $password = 'P@ssw0rd-1234';

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => $password,
            'firstName' => 'Ada',
            'lastName' => 'Lovelace',
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/login', json_encode([
            'email' => $email,
            'password' => $password,
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeResponseIsJson();
        $I->seeResponseJsonMatchesJsonPath('$.token');
    }

    public function theSixthAttemptInARowIsRefusedEvenWithTheRightPassword(ApiTester $I): void
    {
        // A fresh account: the attempts of an earlier run of the suite never count for it.
        $email = sprintf('throttled-%s@example.com', uniqid());
        $password = 'P@ssw0rd-1234';
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/register', json_encode([
            'email' => $email,
            'password' => $password,
            'firstName' => 'Ada',
            'lastName' => 'Lovelace',
        ], JSON_THROW_ON_ERROR));
        $I->seeResponseCodeIs(HttpCode::CREATED);

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->signIn($I, $email, 'pas le bon');
            $I->seeResponseCodeIs(HttpCode::UNAUTHORIZED);
        }
        $this->signIn($I, $email, $password);

        $I->seeResponseCodeIs(HttpCode::TOO_MANY_REQUESTS);
        $I->seeResponseContainsJson([
            'code' => 429,
            'message' => 'Trop de tentatives de connexion : réessaie dans 1 minute.',
        ]);
        $I->dontSeeResponseJsonMatchesJsonPath('$.token');
    }

    private function signIn(ApiTester $I, string $email, string $password): void
    {
        $I->haveHttpHeader('Content-Type', 'application/json');
        $I->sendPost('/api/login', json_encode(['email' => $email, 'password' => $password], JSON_THROW_ON_ERROR));
    }
}

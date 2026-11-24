<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class RefusalPageCest
{
    public function anotherTeamsHuntShowsTheRefusal(FunctionalTester $I): void
    {
        $hunt = $this->huntOf($I, 'createur1@test.com');
        $I->amLoggedInAs($this->user($I, 'createur2@test.com'));

        $I->amOnPage(\sprintf('/creator/hunts/%d/edit', $hunt->getId()));

        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->see('Ce coffre n’est pas le tien', 'h1');
        $I->seeLink('Retour à mes chasses');
    }

    public function anUnknownHuntShowsTheSameRefusal(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user($I, 'createur2@test.com'));

        $I->amOnPage('/creator/hunts/999999/edit');

        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->see('Ce coffre n’est pas le tien', 'h1');
    }

    public function anotherTeamsHaltesShowTheRefusalToo(FunctionalTester $I): void
    {
        $hunt = $this->huntOf($I, 'createur1@test.com');
        $I->amLoggedInAs($this->user($I, 'createur2@test.com'));

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles', $hunt->getId()));

        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->see('Ce coffre n’est pas le tien', 'h1');
    }

    public function anAccountOutsideTheTeamsShowsTheRefusalOfTheAccounts(FunctionalTester $I): void
    {
        $other = $this->user($I, 'createur2@test.com');
        $I->amLoggedInAs($this->user($I, 'createur1@test.com'));

        $I->amOnPage(\sprintf('/creator/users/%d/edit', $other->getId()));

        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->see('Cet équipage n’est pas sous tes ordres', 'h1');
        $I->dontSee('Une chasse');
        $I->seeLink('Retour aux comptes', '/creator/users');
    }

    public function anUnknownAccountShowsTheSameRefusal(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user($I, 'createur1@test.com'));

        $I->amOnPage('/creator/users/999999/edit');

        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
        $I->see('Cet équipage n’est pas sous tes ordres', 'h1');
    }

    private function user(FunctionalTester $I, string $email): User
    {
        /** @var User $user */
        $user = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $user;
    }

    private function huntOf(FunctionalTester $I, string $leaderEmail): TreasureHunt
    {
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $this->user($I, $leaderEmail)]);
        /** @var list<TreasureHunt> $hunts */
        $hunts = $I->grabEntitiesFromRepository(TreasureHunt::class, ['team' => $team]);

        return $hunts[0];
    }
}

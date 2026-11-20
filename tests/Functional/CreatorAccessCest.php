<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Team;
use App\Entity\User;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;
use Doctrine\DBAL\Connection;

final class CreatorAccessCest
{
    public function anonymousIsRedirectedToSignIn(FunctionalTester $I): void
    {
        $I->amOnPage('/creator/hunts');
        $I->seeCurrentRouteIs('creator_login');

        $I->amOnPage('/creator/teams/new');
        $I->seeCurrentRouteIs('creator_login');
    }

    public function userWithoutTeamIsForbidden(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->player($I));

        $I->amOnPage('/creator/hunts');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->amOnPage('/creator/teams');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function userWithoutTeamCanCreateTheirFirstTeam(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->player($I));

        $I->amOnPage('/creator/');
        $I->seeCurrentRouteIs('creator_team_new');
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function creatingATeamOpensTheCreatorArea(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->player($I));
        $this->createTeam($I);

        $I->amOnPage('/creator/hunts');
        $I->seeCurrentRouteIs('creator_hunt_index');
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function creatorRoleIsNeverStored(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->player($I));
        $this->createTeam($I);

        /** @var Connection $connection */
        $connection = $I->grabService('doctrine.dbal.default_connection');
        $roles = $connection->fetchOne('SELECT roles FROM users WHERE email = ?', ['joueur@test.com']);

        $I->assertIsString($roles);
        $I->assertStringNotContainsString('ROLE_CREATOR', $roles);
    }

    public function leavingTheLastTeamClosesTheCreatorArea(FunctionalTester $I): void
    {
        $player = $this->player($I);

        /** @var User $leader */
        $leader = $I->grabEntityFromRepository(User::class, ['email' => 'createur2@test.com']);
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $leader]);
        $team->addMember($player);
        $I->flushToDatabase();

        $I->amLoggedInAs($player);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->click("Quitter l'équipe");

        $I->amOnPage('/creator/hunts');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    private function player(FunctionalTester $I): User
    {
        /** @var User $player */
        $player = $I->grabEntityFromRepository(User::class, ['email' => 'joueur@test.com']);

        return $player;
    }

    private function createTeam(FunctionalTester $I): void
    {
        $I->amOnPage('/creator/teams/new');
        $I->fillField("Nom de l'équipe", 'Les Testeurs');
        $I->click("Créer l'équipe");
    }
}

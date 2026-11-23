<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Team;
use App\Entity\User;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class TeamCest
{
    public function aCreatedTeamIsLedByItsCreator(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user($I, 'joueur@test.com'));
        $this->createTeam($I, 'Les Testeurs');

        $I->amOnPage('/creator/teams');
        $I->see('Les Testeurs', '.team-card-name');
        $I->see('test Test', '.team-card-captain');

        $I->click('Les Testeurs');
        $I->seeCurrentRouteIs('creator_team_show');
        $I->see('test Test', '.team-member-captain');
    }

    public function theLeaderAddsThenRemovesAMember(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $team = $this->teamLedBy($I, $leader);

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->click('Recruter un membre');
        $I->fillField('Adresse e-mail', 'joueur@test.com');
        $I->click("Ajouter à l'équipe");

        $I->seeCurrentRouteIs('creator_team_show');
        $I->see('test Test', '.team-member-name');

        $I->click('button[aria-label="Retirer test Test"]');
        $I->seeCurrentRouteIs('creator_team_show');
        $I->dontSee('test Test', '.team-member-name');
    }

    public function anEmailWithoutAccountShowsTheMessage(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $team = $this->teamLedBy($I, $leader);

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d/members/new', $team->getId()));
        $I->fillField('Adresse e-mail', 'personne@example.com');
        $I->click("Ajouter à l'équipe");

        $I->seeCurrentRouteIs('creator_team_member_new');
        $I->see('Aucun compte ne correspond à cette adresse.');
    }

    public function aMemberWhoIsNotTheLeaderCannotChangeTheMembers(FunctionalTester $I): void
    {
        $member = $this->user($I, 'joueur@test.com');
        $team = $this->teamLedBy($I, $this->user($I, 'createur1@test.com'));
        $team->addMember($member);
        $I->flushToDatabase();

        $I->amLoggedInAs($member);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->dontSee('Recruter un membre');
        $I->dontSeeElement('button[aria-label^="Retirer"]');

        $I->amOnPage(sprintf('/creator/teams/%d/members/new', $team->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->sendAjaxPostRequest(sprintf('/creator/teams/%d/members/new', $team->getId()), [
            'team_member' => ['email' => 'createur2@test.com'],
        ]);
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->amOnPage(sprintf('/creator/teams/%d/edit', $team->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function theLeaderCannotLeaveWithoutHandingTheTeamOver(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $led = $this->teamLedBy($I, $leader);
        $joined = $this->teamLedBy($I, $this->user($I, 'createur2@test.com'));
        $joined->addMember($leader);
        $I->flushToDatabase();

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d', $led->getId()));
        $I->dontSee("Quitter l'équipe");

        // the leader has no leave button: the token comes from a team they only belong to, it is the same for every team
        $I->amOnPage(sprintf('/creator/teams/%d', $joined->getId()));
        $I->sendAjaxPostRequest(sprintf('/creator/teams/%d/leave', $led->getId()), [
            '_token' => $I->grabValueFrom('input[name="_token"]'),
        ]);

        $I->see("Passe d'abord la barre");
        $I->seeInRepository(Team::class, ['id' => $led->getId(), 'leader' => $leader]);
    }

    public function aLeaderWhoHandsTheTeamOverCanLeave(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $member = $this->user($I, 'joueur@test.com');
        $team = $this->teamLedBy($I, $leader);
        $team->addMember($member);
        $I->flushToDatabase();

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->click('Passer la barre à test Test');
        $I->seeInRepository(Team::class, ['id' => $team->getId(), 'leader' => $member]);

        $I->click("Quitter l'équipe");
        $I->seeCurrentRouteIs('creator_team_new');
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function anotherTeamsPageGets403(FunctionalTester $I): void
    {
        $team = $this->teamLedBy($I, $this->user($I, 'createur1@test.com'));

        $I->amLoggedInAs($this->user($I, 'createur2@test.com'));
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function theLeaderRenamesTheTeam(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $team = $this->teamLedBy($I, $leader);

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->click("Renommer l'équipe");
        $I->fillField("Nom de l'équipe", 'Les Cartographes du port');
        $I->click('Renommer');

        $I->seeCurrentRouteIs('creator_team_show');
        $I->see('Les Cartographes du port', 'h1');
    }

    public function aTeamWithHuntsCannotBeDeleted(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $team = $this->teamLedBy($I, $leader);

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->click("Supprimer l'équipe");

        $I->see("L'équipe a encore des chasses");
        $I->seeInRepository(Team::class, ['id' => $team->getId()]);
    }

    public function deletingTheLastTeamClosesTheCreatorArea(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user($I, 'joueur@test.com'));
        $this->createTeam($I, 'Les Testeurs');
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['name' => 'Les Testeurs']);

        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->click("Supprimer l'équipe");

        $I->seeCurrentRouteIs('creator_team_new');
        $I->dontSeeInRepository(Team::class, ['name' => 'Les Testeurs']);
        $I->amOnPage('/creator/hunts');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function theCaptainIsMarkedAndOnlyTheOthersCanBeRemoved(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $team = $this->teamLedBy($I, $leader);
        $team->addMember($this->user($I, 'joueur@test.com'));
        $I->flushToDatabase();

        $I->amLoggedInAs($leader);
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->see('L’équipe '.$team->getName(), 'h1');
        $I->see('Capitaine', '.team-member-captain .tag');
        $I->seeElement('.team-member-captain .team-member-you');
        $I->seeElement('button[aria-label="Retirer test Test"]');
        $I->dontSeeElement(sprintf('button[aria-label="Retirer %s %s"]', $leader->getFirstName(), $leader->getLastName()));
        $I->see('Les membres de l’équipe ne peuvent pas jouer aux chasses qu’ils ont cachées.');
        $I->dontSee('équipage');

        $I->amLoggedInAs($this->user($I, 'joueur@test.com'));
        $I->amOnPage(sprintf('/creator/teams/%d', $team->getId()));
        $I->seeElement('.team-member:not(.team-member-captain) .team-member-you');
        $I->dontSeeElement('.team-member-captain .team-member-you');
        $I->dontSeeElement('.team-helm');
    }

    public function aCreatorInTwoTeamsSeesOneCardPerTeam(FunctionalTester $I): void
    {
        $player = $this->user($I, 'joueur@test.com');
        $first = $this->teamLedBy($I, $this->user($I, 'createur1@test.com'));
        $second = $this->teamLedBy($I, $this->user($I, 'createur2@test.com'));
        $first->addMember($player);
        $second->addMember($player);
        $I->flushToDatabase();

        $I->amLoggedInAs($player);
        $I->amOnPage('/creator/teams');
        $I->seeNumberOfElements('.team-card', 2);
        $I->see((string) $first->getName(), '.team-card-name');
        $I->see((string) $second->getName(), '.team-card-name');
    }

    private function user(FunctionalTester $I, string $email): User
    {
        /** @var User $user */
        $user = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $user;
    }

    private function teamLedBy(FunctionalTester $I, User $leader): Team
    {
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $leader]);

        return $team;
    }

    private function createTeam(FunctionalTester $I, string $name): void
    {
        $I->amOnPage('/creator/teams/new');
        $I->fillField("Nom de l'équipe", $name);
        $I->click("Créer l'équipe");
    }
}

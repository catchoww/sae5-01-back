<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\Team;
use App\Entity\User;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class TeamAccountsCest
{
    private const string TEMPORARY_PASSWORD = 'temporaire-1234';

    public function aMemberSeesTheAccountsOfTheirTeamsOnly(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $member = $this->memberOf($I, $this->teamLedBy($I, $leader), 'Anne', 'Bonny');
        $I->amLoggedInAs($leader);

        $I->amOnPage('/creator/users');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->see('Il n’y a pas d’administrateur', '.notice');
        $I->see('createur1@test.com', 'table');
        $I->see((string) $member->getEmail(), 'table');
        $I->dontSee('createur2@test.com');
        $I->dontSee('joueur@test.com');
    }

    public function anAccountOutsideTheTeamsGivesA403(FunctionalTester $I): void
    {
        $other = $this->user($I, 'createur2@test.com');
        $I->amLoggedInAs($this->user($I, 'createur1@test.com'));

        $I->amOnPage(\sprintf('/creator/users/%d/edit', $other->getId()));

        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function theSearchFiltersTheAccountsByName(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $this->memberOf($I, $this->teamLedBy($I, $leader), 'Anne', 'Bonny');
        $I->amLoggedInAs($leader);

        $I->amOnPage('/creator/users?q=bonny');

        $I->see('Anne Bonny', 'table');
        $I->dontSee('createur1@test.com');
        $I->seeInField('q', 'bonny');
    }

    public function aLeaderCreatesAnAccountThatCanSignIn(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $team = $this->teamLedBy($I, $leader);
        $I->amLoggedInAs($leader);

        $I->amOnPage('/creator/users/new');
        $I->fillField('Prénom', 'Mary');
        $I->fillField('Nom', 'Read');
        $I->fillField('Adresse universitaire', 'mary.read@test.com');
        $I->fillField('Mot de passe temporaire', self::TEMPORARY_PASSWORD);
        $I->selectOption('Équipe', (string) $team->getId());
        $I->click('Créer le compte');

        $I->seeCurrentUrlEquals('/creator/users');
        $I->see('Le compte de Mary est créé');
        $I->see('mary.read@test.com', 'table');
        $account = $this->user($I, 'mary.read@test.com');
        $I->assertTrue($team->isMember($account));

        $I->amOnPage('/creator/logout');
        $I->amOnPage('/creator/login');
        $I->fillField('Adresse universitaire', 'mary.read@test.com');
        $I->fillField('Mot de passe', self::TEMPORARY_PASSWORD);
        $I->click('Entrer');

        $I->seeLink('Se déconnecter', '/creator/logout');
    }

    public function aNewAccountFollowsTheSignUpRules(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->user($I, 'createur1@test.com'));

        $I->amOnPage('/creator/users/new');
        $I->fillField('Prénom', 'Mary');
        $I->fillField('Nom', 'Read');
        $I->fillField('Adresse universitaire', 'createur2@test.com');
        $I->fillField('Mot de passe temporaire', 'court');
        $I->click('Créer le compte');

        $I->see('Un compte existe déjà avec cette adresse.');
        $I->see('Le mot de passe doit faire au moins 12 caractères.');
        $I->dontSeeInRepository(User::class, ['firstName' => 'Mary', 'lastName' => 'Read']);
    }

    public function aMemberWhoIsNotTheLeaderCannotCreateNorEditAnAccount(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $member = $this->memberOf($I, $this->teamLedBy($I, $leader), 'Anne', 'Bonny');
        $I->amLoggedInAs($member);

        $I->amOnPage('/creator/users');
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->see('createur1@test.com', 'table');
        $I->dontSeeLink('Nouveau compte');
        $I->dontSeeElement('a[href$="/edit"]');

        $I->amOnPage('/creator/users/new');
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->amOnPage(\sprintf('/creator/users/%d/edit', $leader->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function aLeaderRenamesAMemberButNotTheirEmail(FunctionalTester $I): void
    {
        $leader = $this->user($I, 'createur1@test.com');
        $member = $this->memberOf($I, $this->teamLedBy($I, $leader), 'Anne', 'Bonny');
        $I->amLoggedInAs($leader);

        $I->amOnPage(\sprintf('/creator/users/%d/edit', $member->getId()));
        $I->dontSeeElement('input[type="email"]');
        $I->dontSeeElement('input[type="password"]');
        $I->fillField('Prénom', 'Grace');
        $I->fillField('Nom', 'O’Malley');
        $I->click('Enregistrer');

        $I->seeCurrentUrlEquals('/creator/users');
        $I->seeInRepository(User::class, ['id' => $member->getId(), 'firstName' => 'Grace', 'lastName' => 'O’Malley', 'email' => $member->getEmail()]);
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

    private function memberOf(FunctionalTester $I, Team $team, string $firstName, string $lastName): User
    {
        $member = new User();
        $member->setEmail(\sprintf('member-%s@example.com', uniqid()));
        $member->setPassword('not-used');
        $member->setFirstName($firstName);
        $member->setLastName($lastName);
        $I->haveInRepository($member);
        $team->addMember($member);
        $I->flushToDatabase();

        return $member;
    }
}

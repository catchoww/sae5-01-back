<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\FunctionalTester;

final class CreatorRegistrationCest
{
    private const string PASSWORD = 'un mot de passe solide';

    public function anAccountIsCreatedAndSignedIn(FunctionalTester $I): void
    {
        $this->register($I, 'anne.bonny@example.com', self::PASSWORD, self::PASSWORD);

        $I->seeCurrentRouteIs('creator_team_new');
        $I->see('Ton compte est créé');
        $I->seeAuthentication();
        $I->seeInRepository(User::class, ['email' => 'anne.bonny@example.com', 'firstName' => 'Anne']);
    }

    public function anEmailAlreadyInUseShowsTheMessage(FunctionalTester $I): void
    {
        $this->register($I, 'joueur@test.com', self::PASSWORD, self::PASSWORD);

        $I->seeCurrentRouteIs('creator_register');
        $I->see('Un compte existe déjà avec cette adresse.');
        $I->dontSeeAuthentication();
    }

    public function mismatchedPasswordsShowTheMessage(FunctionalTester $I): void
    {
        $this->register($I, 'mary.read@example.com', self::PASSWORD, 'un autre mot de passe');

        $I->seeCurrentRouteIs('creator_register');
        $I->see('Les deux mots de passe ne correspondent pas.');
        $I->dontSeeInRepository(User::class, ['email' => 'mary.read@example.com']);
    }

    public function anEmptyNameShowsTheMessage(FunctionalTester $I): void
    {
        $I->amOnPage('/creator/register');
        $I->fillField('#registration_form_email', 'jack.rackham@example.com');
        $I->fillField('#registration_form_plainPassword_first', self::PASSWORD);
        $I->fillField('#registration_form_plainPassword_second', self::PASSWORD);
        $I->click('Créer mon compte');

        $I->see('Indique ton prénom.');
        $I->dontSeeInRepository(User::class, ['email' => 'jack.rackham@example.com']);
    }

    private function register(FunctionalTester $I, string $email, string $password, string $confirmation): void
    {
        $I->amOnPage('/creator/register');
        $I->fillField('#registration_form_firstName', 'Anne');
        $I->fillField('#registration_form_lastName', 'Bonny');
        $I->fillField('#registration_form_email', $email);
        $I->fillField('#registration_form_plainPassword_first', $password);
        $I->fillField('#registration_form_plainPassword_second', $confirmation);
        $I->click('Créer mon compte');
    }
}

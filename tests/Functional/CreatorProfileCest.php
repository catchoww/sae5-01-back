<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\FunctionalTester;

final class CreatorProfileCest
{
    private const string NEW_PASSWORD = 'un nouveau mot de passe';

    public function theNamesAreSaved(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I));
        $I->amOnPage('/creator/profile');
        $I->seeElement('#profile_email[disabled]');

        $I->fillField('#profile_firstName', 'Anne');
        $I->fillField('#profile_lastName', 'Bonny');
        $I->click('Enregistrer');

        $I->seeCurrentRouteIs('creator_profile');
        $I->see('Profil enregistré.');
        $I->seeInRepository(User::class, ['email' => 'createur1@test.com', 'firstName' => 'Anne', 'lastName' => 'Bonny']);
    }

    public function anEmptyNameShowsTheMessage(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I));
        $I->amOnPage('/creator/profile');
        $I->fillField('#profile_firstName', ' ');
        $I->click('Enregistrer');

        $I->see('Indique ton prénom.');
        $I->dontSee('Profil enregistré.');
    }

    public function aWrongCurrentPasswordIsRefused(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I));
        $this->changePassword($I, 'pas le bon mot de passe', self::NEW_PASSWORD);

        $I->seeCurrentRouteIs('creator_profile');
        $I->see('Ce n’est pas ton mot de passe actuel.');
        $I->dontSee('Mot de passe changé.');
    }

    public function aShortPasswordIsRefused(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I));
        $this->changePassword($I, 'password', 'court');

        $I->see('Ton mot de passe doit faire au moins 12 caractères.');
        $I->dontSee('Mot de passe changé.');
    }

    public function theNewPasswordWorksAtTheNextSignIn(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I));
        $this->changePassword($I, 'password', self::NEW_PASSWORD);

        $I->seeCurrentRouteIs('creator_profile');
        $I->see('Mot de passe changé.');

        $I->amOnPage('/creator/logout');
        $I->amOnPage('/creator/login');
        $I->fillField('Adresse universitaire', 'createur1@test.com');
        $I->fillField('Mot de passe', self::NEW_PASSWORD);
        $I->click('Entrer');

        $I->seeAuthentication();
    }

    private function changePassword(FunctionalTester $I, string $current, string $new): void
    {
        $I->amOnPage('/creator/profile');
        $I->fillField('#change_password_currentPassword', $current);
        $I->fillField('#change_password_newPassword', $new);
        $I->click('Changer');
    }

    private function creator(FunctionalTester $I): User
    {
        /** @var User $creator */
        $creator = $I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']);

        return $creator;
    }
}

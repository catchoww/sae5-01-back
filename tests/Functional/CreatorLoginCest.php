<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Factory\UserFactory;
use App\Tests\Support\FunctionalTester;

final class CreatorLoginCest
{
    public function aCreatorSignsInWithTheForm(FunctionalTester $I): void
    {
        $I->amOnPage('/creator/login');
        $I->see('La salle des cartes', 'h1');
        $I->fillField('Adresse universitaire', 'createur1@test.com');
        $I->fillField('Mot de passe', UserFactory::DEFAULT_PASSWORD);
        $I->click('Entrer');

        $I->dontSeeCurrentUrlEquals('/creator/login');
        $I->seeLink('Se déconnecter', '/creator/logout');
    }

    public function aWrongPasswordShowsTheErrorAboveTheFields(FunctionalTester $I): void
    {
        $I->amOnPage('/creator/login');
        $I->fillField('Adresse universitaire', 'createur1@test.com');
        $I->fillField('Mot de passe', 'pas le bon');
        $I->click('Entrer');

        $I->seeCurrentUrlEquals('/creator/login');
        $I->see('Adresse ou mot de passe incorrect.', 'form > .notice-error');
        $I->seeInField('Adresse universitaire', 'createur1@test.com');
        $I->dontSeeLink('Se déconnecter');
    }

    public function theSignUpPageSitsInTheSameFrame(FunctionalTester $I): void
    {
        $I->amOnPage('/creator/register');
        $I->seeElement('.landing .landing-card form');
        $I->see('ici, c’est toi qui caches les trésors.');
        $I->seeLink('Se connecter', '/creator/login');
    }
}

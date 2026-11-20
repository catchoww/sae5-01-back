<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

/**
 * Behind the single address, /assets/ belongs to the player app: the back office keeps its files
 * under /creator/assets/ and links to the app from its menu.
 */
final class BackOfficeLayoutCest
{
    public function theMenuLeadsToThePlayerAppAndToSignOut(FunctionalTester $I): void
    {
        $I->amLoggedInAs($I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']));

        $I->amOnPage('/creator/hunts');
        $I->seeLink('Jouer', '/');
        $I->seeLink('Se déconnecter', '/creator/logout');
    }

    public function theMenuMarksTheCurrentSection(FunctionalTester $I): void
    {
        $I->amLoggedInAs($I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']));

        $I->amOnPage('/creator/hunts/new');
        $I->seeElement('nav a[aria-current="page"][href="/creator/hunts"]');
        $I->dontSeeElement('nav a[aria-current="page"][href="/creator/teams"]');

        $I->amOnPage('/creator/teams');
        $I->seeElement('nav a[aria-current="page"][href="/creator/teams"]');
        $I->dontSeeElement('nav a[aria-current="page"][href="/creator/hunts"]');
    }

    public function theProfileCardSaysWhoIsSignedIn(FunctionalTester $I): void
    {
        $I->amLoggedInAs($I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']));

        $I->amOnPage('/creator/hunts');
        $I->see('chef d’équipe', 'a[href="/creator/profile"]');
    }

    public function theSignInAndSignUpLoadTheirFilesUnderCreator(FunctionalTester $I): void
    {
        foreach (['/creator/login', '/creator/register'] as $page) {
            $I->amOnPage($page);
            $I->seeResponseCodeIs(HttpCode::OK);
            $I->seeInSource('"/creator/assets/');
            $I->dontSeeInSource('"/assets/');
        }
    }

    public function theBackOfficePagesLoadTheirFilesUnderCreator(FunctionalTester $I): void
    {
        $I->amLoggedInAs($I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']));

        $I->amOnPage('/creator/hunts');
        $I->seeInSource('"/creator/assets/');
        $I->dontSeeInSource('"/assets/');
    }

    public function theDifficultyChoicesAreGroupedUnderTheirQuestion(FunctionalTester $I): void
    {
        $I->amLoggedInAs($I->grabEntityFromRepository(User::class, ['email' => 'createur1@test.com']));

        $I->amOnPage('/creator/hunts/new');
        $I->see('Difficulté', 'fieldset > legend');
        $I->seeElement('fieldset label.choice input[type="radio"][value="hard"]');
    }
}

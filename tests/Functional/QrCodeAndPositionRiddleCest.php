<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\QrCodeRiddle;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\TreasureHuntStatus;
use App\Service\QrCodeImage;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

/**
 * QR code and position riddles in the back office (#55): the token the server draws, the
 * poster that prints it, a new token, and the point to reach with its radius.
 */
final class QrCodeAndPositionRiddleCest
{
    public function aCreatorAddsAQrCodeRiddleWhoseTokenTheServerDraws(FunctionalTester $I): void
    {
        $creator = $this->creator($I);
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/qr_code', $hunt->getId()));
        $I->dontSeeElement('[name="qr_code_riddle[expectedToken]"]');
        $I->fillField('#qr_code_riddle_question', 'Trouve l’affiche près du distributeur.');
        $I->fillField('#qr_code_riddle_placeName', 'Hall du bâtiment M');
        $I->click('Ajouter l’énigme');

        $I->seeCurrentRouteIs('creator_riddle_index');
        /** @var QrCodeRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(QrCodeRiddle::class, [
            'question' => 'Trouve l’affiche près du distributeur.',
            'treasureHunt' => $hunt->getId(),
        ]);
        $I->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{20}$/', (string) $riddle->getExpectedToken());
        $I->see('Affiche');
    }

    public function thePosterPrintsTheTokenOfItsRiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I);
        $hunt = $this->draftOf($I, $creator);
        $this->freeTextRiddle($I, $hunt, 1);
        $riddle = $this->qrCodeRiddle($I, $hunt, 2, 'POSTERTOKEN2345678AB');
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/poster', $hunt->getId(), $riddle->getId()));

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeElement('.poster-qr img', ['src' => new QrCodeImage()->dataUri('POSTERTOKEN2345678AB')]);
        $I->see('Halte II', '.poster-halte');
        $I->see('Hall du bâtiment M', '.poster-place');
        $I->see('ne révèle rien de la réponse');
        $I->see('Avant de coller');
    }

    public function aNewTokenReplacesTheOldOne(FunctionalTester $I): void
    {
        $creator = $this->creator($I);
        $hunt = $this->draftOf($I, $creator);
        $riddleId = $this->qrCodeRiddle($I, $hunt, 1, 'OLDTOKEN23456789ABCD')->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/edit', $hunt->getId(), $riddleId));
        $I->click('Générer un nouveau code');

        $I->seeCurrentRouteIs('creator_riddle_edit');
        $I->see('Nouveau code généré');
        $I->dontSeeInRepository(QrCodeRiddle::class, ['id' => $riddleId, 'expectedToken' => 'OLDTOKEN23456789ABCD']);
    }

    public function aCreatorAddsAPositionRiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I);
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/position', $hunt->getId()));
        $I->see('Ma position');
        $I->fillField('#geo_riddle_question', 'Rejoins la statue du parvis.');
        $I->fillField('#geo_riddle_latitude', '49.2401234');
        $I->fillField('#geo_riddle_longitude', '4.0629876');
        $I->fillField('#geo_riddle_radiusMeter', '50');
        $I->click('Ajouter l’énigme');

        $I->seeCurrentRouteIs('creator_riddle_index');
        /** @var GeoRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(GeoRiddle::class, [
            'question' => 'Rejoins la statue du parvis.',
            'treasureHunt' => $hunt->getId(),
        ]);
        $I->assertEqualsWithDelta(49.2401234, (float) $riddle->getLatitude(), 0.0000001);
        $I->assertEqualsWithDelta(4.0629876, (float) $riddle->getLongitude(), 0.0000001);
        $I->assertSame(50, $riddle->getRadiusMeter());
    }

    public function aPositionRiddleNeedsItsPointAndARadiusFrom10To500Metres(FunctionalTester $I): void
    {
        $creator = $this->creator($I);
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/position', $hunt->getId()));
        $I->fillField('#geo_riddle_question', 'Trop loin');
        $I->fillField('#geo_riddle_radiusMeter', '600');
        $I->click('Ajouter l’énigme');

        $I->see('Indique la latitude du point à atteindre.');
        $I->see('Indique la longitude du point à atteindre.');
        $I->see('Le rayon va de 10 à 500 mètres.');
        $I->dontSeeInRepository(GeoRiddle::class, ['question' => 'Trop loin']);
    }

    public function onlyAQrCodeRiddleHasAPosterAndAToken(FunctionalTester $I): void
    {
        $creator = $this->creator($I);
        $hunt = $this->draftOf($I, $creator);
        $riddleId = $this->freeTextRiddle($I, $hunt, 1)->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/poster', $hunt->getId(), $riddleId));
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    public function anotherTeamCannotPrintThePoster(FunctionalTester $I): void
    {
        $hunt = $this->draftOf($I, $this->creator($I));
        $riddleId = $this->qrCodeRiddle($I, $hunt, 1, 'FOREIGNTOKEN23456789')->getId();
        $I->amLoggedInAs($this->creator($I, 'createur2@test.com'));

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/poster', $hunt->getId(), $riddleId));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    private function qrCodeRiddle(FunctionalTester $I, TreasureHunt $hunt, int $order, string $token): QrCodeRiddle
    {
        $riddle = new QrCodeRiddle()
            ->setExpectedToken($token)
            ->setOrderInHunt($order)
            ->setQuestion('Scanne l’affiche.')
            ->setPlaceName('Hall du bâtiment M')
            ->setPenaltySeconds(30);
        $hunt->addRiddle($riddle);
        $I->haveInRepository($riddle);

        return $riddle;
    }

    private function freeTextRiddle(FunctionalTester $I, TreasureHunt $hunt, int $order): FreeTextRiddle
    {
        $riddle = new FreeTextRiddle()
            ->setAcceptedAnswers(['Reims'])
            ->setOrderInHunt($order)
            ->setQuestion('Dans quelle ville ?')
            ->setPenaltySeconds(30);
        $hunt->addRiddle($riddle);
        $I->haveInRepository($riddle);

        return $riddle;
    }

    private function creator(FunctionalTester $I, string $email = 'createur1@test.com'): User
    {
        /** @var User $user */
        $user = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $user;
    }

    private function draftOf(FunctionalTester $I, User $leader): TreasureHunt
    {
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $leader]);
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['team' => $team, 'status' => TreasureHuntStatus::Draft]);

        return $hunt;
    }
}

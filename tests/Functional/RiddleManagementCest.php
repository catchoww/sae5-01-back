<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\Riddle;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\TreasureHuntStatus;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class RiddleManagementCest
{
    public function aCreatorAddsAFreeTextRiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/free_text', $hunt->getId()));
        $I->fillField('#free_text_riddle_question', 'Dans quelle ville se trouve cet IUT ?');
        $I->fillField('#free_text_riddle_placeName', 'Hall du bâtiment M');
        $I->fillField('#free_text_riddle_penaltySeconds', '30');
        $I->fillField('#free_text_riddle_acceptedAnswers', "Reims\n\n  Reims Champagne  ");
        $I->attachFile('#free_text_riddle_placeImage', 'place.png');
        $I->click('Ajouter l’énigme');

        $I->seeCurrentRouteIs('creator_riddle_index');
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, [
            'question' => 'Dans quelle ville se trouve cet IUT ?',
            'treasureHunt' => $hunt->getId(),
        ]);
        $I->assertSame(['Reims', 'Reims Champagne'], $riddle->getAcceptedAnswers());
        $I->assertSame(1, $riddle->getOrderInHunt());
        $I->assertSame($hunt->getId(), $riddle->getTreasureHunt()?->getId());
        $I->assertStringStartsWith('/creator/uploads/riddles/', (string) $riddle->getPlaceImagePath());
    }

    public function anImageThatIsNotAPhotoIsRefused(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/free_text', $hunt->getId()));
        $I->fillField('#free_text_riddle_question', 'Une question');
        $I->fillField('#free_text_riddle_acceptedAnswers', 'Une réponse');
        $I->attachFile('#free_text_riddle_placeImage', 'notes.txt');
        $I->click('Ajouter l’énigme');

        $I->see('Envoie une photo JPEG, PNG ou WebP.');
        $I->dontSeeInRepository(FreeTextRiddle::class, ['question' => 'Une question']);
    }

    public function aCreatorAddsAChoiceRiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/choice', $hunt->getId()));
        $I->fillField('#choice_riddle_question', 'Combien de types d’énigmes ce jeu propose-t-il ?');
        $I->fillField('#choice_riddle_penaltySeconds', '30');
        $I->fillField('#choice_riddle_choice_a', 'Deux');
        $I->fillField('#choice_riddle_choice_b', 'Trois');
        $I->fillField('#choice_riddle_choice_c', 'Quatre');
        $I->checkOption('#choice_riddle_correct_c');
        $I->click('Ajouter l’énigme');

        $I->seeCurrentRouteIs('creator_riddle_index');
        /** @var ChoiceRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(ChoiceRiddle::class, [
            'question' => 'Combien de types d’énigmes ce jeu propose-t-il ?',
            'treasureHunt' => $hunt->getId(),
        ]);
        $I->assertSame([
            ['id' => 'a', 'label' => 'Deux'],
            ['id' => 'b', 'label' => 'Trois'],
            ['id' => 'c', 'label' => 'Quatre'],
        ], $riddle->getChoices());
        $I->assertSame(['c'], $riddle->getCorrectChoiceIds());
    }

    public function aChoiceRiddleNeedsARightChoice(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/choice', $hunt->getId()));
        $I->fillField('#choice_riddle_question', 'Sans bonne réponse');
        $I->fillField('#choice_riddle_choice_a', 'Oui');
        $I->fillField('#choice_riddle_choice_b', 'Non');
        $I->click('Ajouter l’énigme');

        $I->see('Coche au moins une bonne réponse.');
        $I->dontSeeInRepository(ChoiceRiddle::class, ['question' => 'Sans bonne réponse']);
    }

    public function aCreatorEditsARiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $riddleId = $this->freeTextRiddle($I, $hunt, 1, 'Ancienne question')->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/edit', $hunt->getId(), $riddleId));
        $I->fillField('#free_text_riddle_question', 'Nouvelle question');
        $I->click('Enregistrer');

        $I->seeCurrentRouteIs('creator_riddle_index');
        $I->seeInRepository(FreeTextRiddle::class, ['id' => $riddleId, 'question' => 'Nouvelle question']);
    }

    public function aCreatorReordersTheRiddles(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $firstId = $this->freeTextRiddle($I, $hunt, 1, 'Première')->getId();
        $secondId = $this->freeTextRiddle($I, $hunt, 2, 'Deuxième')->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles', $hunt->getId()));
        $I->submitForm(\sprintf('form[action="/creator/hunts/%d/riddles/%d/move/down"]', $hunt->getId(), $firstId), []);

        $I->seeInRepository(FreeTextRiddle::class, ['id' => $firstId, 'orderInHunt' => 2]);
        $I->seeInRepository(FreeTextRiddle::class, ['id' => $secondId, 'orderInHunt' => 1]);
    }

    public function aCreatorDeletesARiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $riddleId = $this->freeTextRiddle($I, $hunt, 1, 'À supprimer')->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/delete', $hunt->getId(), $riddleId));
        $I->see('Cette action est définitive.');
        $I->click('Supprimer définitivement');

        $I->seeCurrentRouteIs('creator_riddle_index');
        $I->dontSeeInRepository(FreeTextRiddle::class, ['id' => $riddleId]);
    }

    public function theLastRiddleOfAPublishedHuntCannotBeDeleted(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $riddleId = $this->freeTextRiddle($I, $hunt, 1, 'La seule halte')->getId();
        $this->publish($I, $hunt);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles', $hunt->getId()));
        $I->see('elle garde au moins une énigme', '#last-riddle');
        $I->dontSeeLink('Supprimer');
        $I->seeElement('button[disabled]', ['aria-describedby' => 'last-riddle']);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/delete', $hunt->getId(), $riddleId));
        $I->seeCurrentRouteIs('creator_riddle_index');
        $I->see('Une chasse publiée garde au moins une énigme');
        $I->seeInRepository(FreeTextRiddle::class, ['id' => $riddleId]);
    }

    public function aDraftCanLoseAllItsRiddles(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $riddleId = $this->freeTextRiddle($I, $hunt, 1, 'La seule halte')->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/delete', $hunt->getId(), $riddleId));
        $I->click('Supprimer définitivement');

        $I->dontSeeInRepository(FreeTextRiddle::class, ['treasureHunt' => $hunt->getId()]);
        $I->see('Cette chasse n’a pas encore d’énigme.');
    }

    public function aPublishedHuntWithTwoRiddlesCanLoseOne(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $keptId = $this->freeTextRiddle($I, $hunt, 1, 'Halte gardée')->getId();
        $deletedId = $this->freeTextRiddle($I, $hunt, 2, 'Halte retirée')->getId();
        $this->publish($I, $hunt);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles', $hunt->getId()));
        $I->dontSeeElement('#last-riddle');
        $I->click('a[aria-label="Supprimer la halte 2"]');
        $I->click('Supprimer définitivement');

        $I->dontSeeInRepository(FreeTextRiddle::class, ['id' => $deletedId]);
        $I->seeInRepository(FreeTextRiddle::class, ['id' => $keptId]);
        $I->see('elle garde au moins une énigme', '#last-riddle');
    }

    public function aJoinedHuntKeepsItsCourseButItsRiddlesCanBeFixed(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => 'Le secret de Barbe-Noire']);
        $I->assertFalse($hunt->getParticipations()->isEmpty());
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, ['treasureHunt' => $hunt]);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles', $hunt->getId()));
        $I->see('Des joueurs ont déjà rejoint cette chasse');
        $I->dontSeeElement('form[action$="/move/down"]');

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/free_text', $hunt->getId()));
        $I->seeCurrentRouteIs('creator_riddle_index');

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/delete', $hunt->getId(), $riddle->getId()));
        $I->seeCurrentRouteIs('creator_riddle_index');
        $I->seeInRepository(Riddle::class, ['id' => $riddle->getId()]);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/edit', $hunt->getId(), $riddle->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
    }

    public function anotherTeamsHuntGivesA403(FunctionalTester $I): void
    {
        $hunt = $this->draftOf($I, $this->creator($I, 'createur1@test.com'));
        $I->amLoggedInAs($this->creator($I, 'createur2@test.com'));

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/free_text', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function aRiddleOfAnotherHuntGivesA404(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $draft = $this->draftOf($I, $creator);
        /** @var TreasureHunt $other */
        $other = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => 'Le secret de Barbe-Noire']);
        /** @var Riddle $foreign */
        $foreign = $I->grabEntityFromRepository(FreeTextRiddle::class, ['treasureHunt' => $other]);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/%d/edit', $draft->getId(), $foreign->getId()));
        $I->seeResponseCodeIs(HttpCode::NOT_FOUND);
    }

    private function freeTextRiddle(FunctionalTester $I, TreasureHunt $hunt, int $order, string $question): FreeTextRiddle
    {
        $riddle = new FreeTextRiddle()
            ->setAcceptedAnswers(['Reims'])
            ->setOrderInHunt($order)
            ->setQuestion($question)
            ->setPenaltySeconds(30);
        $hunt->addRiddle($riddle);
        $I->haveInRepository($riddle);

        return $riddle;
    }

    private function publish(FunctionalTester $I, TreasureHunt $hunt): void
    {
        $hunt->publish(new \DateTimeImmutable());
        $I->flushToDatabase();
    }

    private function creator(FunctionalTester $I, string $email): User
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

    public function theMapFillsThePointToReachOrThePlace(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $hunt = $this->draftOf($I, $creator);
        $I->amLoggedInAs($creator);

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/position', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeElement('[data-halte-map][data-latitude="#geo_riddle_latitude"][data-radius="#geo_riddle_radiusMeter"]');

        $I->amOnPage(\sprintf('/creator/hunts/%d/riddles/new/free_text', $hunt->getId()));
        $I->seeElement('[data-halte-map][data-latitude="#free_text_riddle_placeLatitude"]');
        $I->dontSeeElement('[data-halte-map][data-radius]');
    }
}

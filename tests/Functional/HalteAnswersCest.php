<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Answer\FreeTextAnswerChecker;
use App\ApiResource\RiddleAnswer;
use App\DataFixtures\DemoHuntFixtures;
use App\Entity\Attempt;
use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Factory\AttemptFactory;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class HalteAnswersCest
{
    public function theCountsMatchThePlayedDemoParticipations(FunctionalTester $I): void
    {
        $hunt = $this->playedHunt($I);
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));

        foreach ([FreeTextRiddle::class, ChoiceRiddle::class] as $type) {
            /** @var Riddle $riddle */
            $riddle = $I->grabEntityFromRepository($type, ['treasureHunt' => $hunt]);
            $solved = 0;
            $wrong = 0;
            foreach ($I->grabEntitiesFromRepository(RiddleProgress::class, ['riddle' => $riddle]) as $progress) {
                $solved += null === $progress->getSolvedAt() ? 0 : 1;
                $wrong += [] === $I->grabEntitiesFromRepository(Attempt::class, ['riddleProgress' => $progress, 'correct' => false]) ? 0 : 1;
            }
            $I->assertGreaterThan(0, $solved);

            $I->amOnPage(\sprintf('/creator/hunts/%d/results?halte=%d', $hunt->getId(), $riddle->getId()));
            $I->seeResponseCodeIs(HttpCode::OK);
            $I->assertSame($solved, (int) $I->grabTextFrom('.answer-accepted .answer-count'));
            if ($riddle instanceof ChoiceRiddle) {
                // In the dataset, every wrong answer ticks the same wrong choice.
                $I->assertSame($wrong, (int) $I->grabTextFrom('.answer-refused .answer-count'));
            }
        }
    }

    public function theSameAnswerWrittenThreeWaysIsOfferedThenAccepted(FunctionalTester $I): void
    {
        $hunt = $this->playedHunt($I);
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, ['treasureHunt' => $hunt]);
        $riddle->setCaseSensitive(false)->setAccentSensitive(false);
        foreach ([' Mille  sept CENT ', 'mille sept cent', 'Mille sépt cent'] as $minutes => $text) {
            $this->wrongAnswer($I, $riddle, $text, new \DateTimeImmutable(\sprintf('-%d minutes', 30 - $minutes)));
        }
        $I->flushToDatabase();

        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));
        $I->amOnPage(\sprintf('/creator/hunts/%d/results?halte=%d', $hunt->getId(), $riddle->getId()));
        $I->see('Mille sept CENT', '.answer-refused .answer-label');
        $I->see("3 joueurs ont écrit «\u{a0}Mille sept CENT\u{a0}»", '.answers-suggestion');

        $I->click("Accepter «\u{a0}Mille sept CENT\u{a0}»");

        $I->seeCurrentRouteIs('creator_result_index');
        $I->see("«\u{a0}Mille sept CENT\u{a0}» est acceptée");
        $I->see('Mille sept CENT', '.answer-accepted .answer-label');
        $I->dontSeeElement('.answers-suggestion');

        $I->clearEntityManager();
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, ['id' => $riddle->getId()]);
        $I->assertContains('Mille sept CENT', $riddle->getAcceptedAnswers());
        $nextAttempt = new RiddleAnswer();
        $nextAttempt->text = 'MILLE SEPT CENT';
        $I->assertTrue($I->grabService(FreeTextAnswerChecker::class)->isRight($riddle, $nextAttempt));
        // The past attempts keep their verdict, and the times with them.
        $I->seeInRepository(Attempt::class, ['submittedAnswer' => AttemptFactory::text('mille sept cent'), 'correct' => false]);
    }

    public function theRunOfTheDefenceMakesTheThirdOldSpelling(FunctionalTester $I): void
    {
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => DemoHuntFixtures::NAME]);
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, ['treasureHunt' => $hunt]);
        $results = \sprintf('/creator/hunts/%d/results?halte=%d', $hunt->getId(), $riddle->getId());
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));

        $I->amOnPage($results);
        $I->see(DemoHuntFixtures::OLD_SPELLING, '.answer-refused .answer-label');
        $I->assertSame(2, (int) $I->grabTextFrom('.answer-refused .answer-count'));
        $I->dontSeeElement('.answers-suggestion');

        $this->wrongAnswer($I, $riddle, DemoHuntFixtures::OLD_SPELLING, new \DateTimeImmutable('-1 minute'));
        $I->flushToDatabase();

        $I->amOnPage($results);
        $I->see("3 joueurs ont écrit «\u{a0}Rheims\u{a0}»", '.answers-suggestion');
    }

    public function anotherTeamGetsA403(FunctionalTester $I): void
    {
        $hunt = $this->playedHunt($I);
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, ['treasureHunt' => $hunt]);
        $I->amLoggedInAs($this->creator($I, 'createur2@test.com'));

        $I->amOnPage(\sprintf('/creator/hunts/%d/results?halte=%d', $hunt->getId(), $riddle->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->sendAjaxPostRequest(
            \sprintf('/creator/hunts/%d/riddles/%d/accepted-answers', $hunt->getId(), $riddle->getId()),
            ['_token' => 'any', 'answer' => 'Mille sept cent'],
        );
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
        $I->clearEntityManager();
        /** @var FreeTextRiddle $riddle */
        $riddle = $I->grabEntityFromRepository(FreeTextRiddle::class, ['id' => $riddle->getId()]);
        $I->assertNotContains('Mille sept cent', $riddle->getAcceptedAnswers());
    }

    private function creator(FunctionalTester $I, string $email): User
    {
        /** @var User $creator */
        $creator = $I->grabEntityFromRepository(User::class, ['email' => $email]);

        return $creator;
    }

    /**
     * The hunt the dataset plays on: createur1's published one, not the presentation hunt.
     */
    private function playedHunt(FunctionalTester $I): TreasureHunt
    {
        /** @var Team $team */
        $team = $I->grabEntityFromRepository(Team::class, ['leader' => $this->creator($I, 'createur1@test.com')]);
        $hunts = array_filter(
            $I->grabEntitiesFromRepository(TreasureHunt::class, ['team' => $team, 'status' => TreasureHuntStatus::Published]),
            static fn (TreasureHunt $hunt): bool => DemoHuntFixtures::NAME !== $hunt->getName(),
        );
        $hunt = reset($hunts);
        $I->assertInstanceOf(TreasureHunt::class, $hunt);

        return $hunt;
    }

    /**
     * A new player who gave one wrong answer to the riddle.
     */
    private function wrongAnswer(FunctionalTester $I, Riddle $riddle, string $text, \DateTimeImmutable $at): void
    {
        $player = new User();
        $player->setEmail(\sprintf('player-%s@example.com', uniqid()));
        $player->setPassword('not-used');
        $player->setFirstName('Joueur');
        $player->setLastName('Matelot');
        $I->haveInRepository($player);

        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($riddle->getTreasureHunt());
        $participation->setStatus(ParticipationStatus::InProgress);
        $participation->setStartedAt($at);
        $I->haveInRepository($participation);

        $progress = new RiddleProgress();
        $progress->setParticipation($participation);
        $progress->setRiddle($riddle);
        $progress->setUnlockedAt($at);
        $I->haveInRepository($progress);

        $attempt = new Attempt();
        $attempt->setRiddleProgress($progress);
        $attempt->setSubmittedAnswer(AttemptFactory::text($text));
        $attempt->setSubmittedAt($at);
        $I->haveInRepository($attempt);
    }
}

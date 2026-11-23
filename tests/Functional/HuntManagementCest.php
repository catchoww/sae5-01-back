<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Repository\TreasureHuntRepository;
use App\Tests\Support\FunctionalTester;
use Codeception\Util\HttpCode;

final class HuntManagementCest
{
    public function theListShowsOnlyTheHuntsOfTheTeams(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $own = $this->huntOf($I, $creator, TreasureHuntStatus::Published);
        $other = $this->huntOf($I, $this->creator($I, 'createur2@test.com'), TreasureHuntStatus::Published);

        $I->amLoggedInAs($creator);
        $I->amOnPage('/creator/hunts');

        $I->seeResponseCodeIs(HttpCode::OK);
        $I->seeElement(sprintf('a[href="/creator/hunts/%d/edit"]', $own->getId()));
        $I->dontSeeElement(sprintf('a[href="/creator/hunts/%d/edit"]', $other->getId()));
    }

    public function aCreatorCreatesADraft(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $I->amLoggedInAs($creator);

        $I->amOnPage('/creator/hunts/new');
        $I->fillField('#treasure_hunt_name', 'La chasse de test');
        $I->fillField('#treasure_hunt_description', 'Trois haltes autour du campus.');
        $I->fillField('#treasure_hunt_area', 'Bâtiment M');
        $I->selectOption('treasure_hunt[difficulty]', 'hard');
        $I->selectOption('treasure_hunt[emblem]', 'lighthouse');
        $I->selectOption('#treasure_hunt_team', (string) $this->teamLedBy($I, $creator)->getId());
        $I->click('Créer la chasse');

        $I->seeCurrentRouteIs('creator_hunt_index');
        $I->seeInRepository(TreasureHunt::class, [
            'name' => 'La chasse de test',
            'area' => 'Bâtiment M',
            'difficulty' => HuntDifficulty::Hard,
            'emblem' => HuntEmblem::Lighthouse,
            'status' => TreasureHuntStatus::Draft,
            'creator' => $creator,
        ]);
    }

    public function anEmptyNameShowsTheMessage(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));

        $I->amOnPage('/creator/hunts/new');
        $I->fillField('#treasure_hunt_description', 'Une chasse sans nom.');
        $I->click('Créer la chasse');

        $I->see('Donne un nom à ta chasse.');
    }

    public function anEmptyAreaShowsTheMessage(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));

        $I->amOnPage('/creator/hunts/new');
        $I->fillField('#treasure_hunt_name', 'Une chasse sans zone');
        $I->fillField('#treasure_hunt_description', 'Personne ne sait où elle se joue.');
        $I->click('Créer la chasse');

        $I->see('Indique où se joue ta chasse.');
    }

    public function aCreatorEditsAHunt(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $draft = $this->huntOf($I, $creator, TreasureHuntStatus::Draft);
        $I->amLoggedInAs($creator);

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $draft->getId()));
        $I->fillField('#treasure_hunt_name', 'Le nouveau nom');
        $I->click('Enregistrer');

        $I->seeCurrentRouteIs('creator_hunt_index');
        $I->seeInRepository(TreasureHunt::class, ['id' => $draft->getId(), 'name' => 'Le nouveau nom']);
    }

    public function publishingNeedsARiddle(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $draftId = $this->huntOf($I, $creator, TreasureHuntStatus::Draft)->getId();
        $publishForm = sprintf('form[action="/creator/hunts/%d/publish"]', $draftId);
        $I->amLoggedInAs($creator);

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $draftId));
        $I->see('Une chasse sans énigme ne peut pas être publiée.', '.notice-error');
        $I->seeElement($publishForm.' button[disabled]');
        $I->submitForm($publishForm, []);
        $I->seeCurrentUrlEquals(sprintf('/creator/hunts/%d/edit', $draftId));
        $I->see('Ajoute au moins une énigme avant de publier cette chasse.');
        $I->seeInRepository(TreasureHunt::class, ['id' => $draftId, 'status' => TreasureHuntStatus::Draft]);

        /** @var TreasureHunt $draft */
        $draft = $I->grabEntityFromRepository(TreasureHunt::class, ['id' => $draftId]);
        $riddle = new FreeTextRiddle()
            ->setOrderInHunt(1)
            ->setQuestion('Quelle est la couleur du cheval blanc ?')
            ->setPenaltySeconds(60)
            ->setAcceptedAnswers(['blanc']);
        $draft->addRiddle($riddle);
        $I->haveInRepository($riddle);

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $draftId));
        $I->dontSee('Une chasse sans énigme ne peut pas être publiée.');
        $I->click('Publier');

        $I->seeCurrentUrlEquals(sprintf('/creator/hunts/%d/edit', $draftId));
        $I->seeInRepository(TreasureHunt::class, ['id' => $draftId, 'status' => TreasureHuntStatus::Published]);
        $I->assertNotNull($I->grabFromRepository(TreasureHunt::class, 'publishedAt', ['id' => $draftId]));
        $I->see('Mettre à quai (archiver)');
    }

    public function aPublishedHuntIsArchived(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $published = $this->huntOf($I, $creator, TreasureHuntStatus::Published);
        $I->amLoggedInAs($creator);

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $published->getId()));
        $I->click('Mettre à quai (archiver)');

        $I->seeCurrentUrlEquals(sprintf('/creator/hunts/%d/edit', $published->getId()));
        $I->seeInRepository(TreasureHunt::class, ['id' => $published->getId(), 'status' => TreasureHuntStatus::Archived]);
        $I->dontSee('Mettre à quai (archiver)');
    }

    public function aDraftIsDeletedAfterConfirmation(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $draft = $this->huntOf($I, $creator, TreasureHuntStatus::Draft);
        $id = $draft->getId();
        $I->amLoggedInAs($creator);

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $id));
        $I->click('Couler la chasse');
        $I->see('Cette action est définitive.');
        $I->click('Supprimer définitivement');

        $I->seeCurrentRouteIs('creator_hunt_index');
        $I->dontSeeInRepository(TreasureHunt::class, ['id' => $id]);
    }

    public function theSidePanelSumsUpTheLifeOfTheHunt(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $draft = $this->huntOf($I, $creator, TreasureHuntStatus::Draft);
        $this->participation($I, $draft, ParticipationStatus::Finished, 25 * 60);
        $this->participation($I, $draft, ParticipationStatus::Finished, 21 * 60 + 4);
        $this->participation($I, $draft, ParticipationStatus::InProgress, null);
        $I->amLoggedInAs($creator);

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $draft->getId()));

        $I->see('3 joueurs', '.hunt-life-stats');
        $I->see('2 ont fini', '.hunt-life-stats');
        $I->see('21:04 record', '.hunt-life-stats');
        $I->see('3 joueurs y ont participé : elle ne peut plus être coulée, seulement mise à quai.');
        $I->dontSeeLink('Couler la chasse');
    }

    public function aJoinedHuntCannotBeDeleted(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        $published = $this->huntOf($I, $creator, TreasureHuntStatus::Published);
        $I->assertFalse($published->getParticipations()->isEmpty());
        $I->amLoggedInAs($creator);

        $I->amOnPage(sprintf('/creator/hunts/%d/delete', $published->getId()));

        $I->seeCurrentUrlEquals(sprintf('/creator/hunts/%d/edit', $published->getId()));
        $I->see('Des joueurs ont déjà rejoint cette chasse');
        $I->seeInRepository(TreasureHunt::class, ['id' => $published->getId()]);
    }

    public function anotherTeamsHuntGivesA403(FunctionalTester $I): void
    {
        $hunt = $this->huntOf($I, $this->creator($I, 'createur1@test.com'), TreasureHuntStatus::Published);
        $I->amLoggedInAs($this->creator($I, 'createur2@test.com'));

        $I->amOnPage(sprintf('/creator/hunts/%d/edit', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);

        $I->amOnPage(sprintf('/creator/hunts/%d/delete', $hunt->getId()));
        $I->seeResponseCodeIs(HttpCode::FORBIDDEN);
    }

    public function aUserWithoutTeamIsSentToTeamCreation(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'joueur@test.com'));

        $I->amOnPage('/creator/hunts/new');

        $I->seeCurrentRouteIs('creator_team_new');
        $I->see('Crée d’abord ton équipe');
    }

    private function creator(FunctionalTester $I, string $email): User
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

    private function participation(FunctionalTester $I, TreasureHunt $hunt, ParticipationStatus $status, ?int $totalTimeSeconds): void
    {
        $player = new User();
        $player->setEmail(sprintf('player-%s@example.com', uniqid()));
        $player->setPassword('not-used');
        $player->setFirstName('Anne');
        $player->setLastName('Bonny');
        $I->haveInRepository($player);

        $participation = new Participation();
        $participation->setParticipant($player);
        $participation->setTreasureHunt($hunt);
        $participation->setStatus($status);
        $participation->setStartedAt(new \DateTimeImmutable('-2 hours'));
        $participation->setTotalTimeSeconds($totalTimeSeconds);
        $I->haveInRepository($participation);
    }

    private function huntOf(FunctionalTester $I, User $leader, TreasureHuntStatus $status): TreasureHunt
    {
        /** @var list<TreasureHunt> $hunts */
        $hunts = $I->grabEntitiesFromRepository(TreasureHunt::class, [
            'team' => $this->teamLedBy($I, $leader),
            'status' => $status,
        ]);

        return $hunts[0];
    }

    public function theSearchFiltersTheHuntsByName(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'createur1@test.com'));

        $I->amOnPage('/creator/hunts?q=barbe');

        $I->see('Le secret de Barbe-Noire', '.hunt-card');
        $I->dontSee('Le coffre de la soutenance');
        $I->seeInField('q', 'barbe');
    }

    public function theSearchNeverListsAnotherTeamsHunt(FunctionalTester $I): void
    {
        $I->amLoggedInAs($this->creator($I, 'createur2@test.com'));

        $I->amOnPage('/creator/hunts?q=barbe');

        $I->dontSee('Le secret de Barbe-Noire');
        $I->see('Aucune chasse ne contient « barbe »');
    }

    public function theRecordIsTheBestFinishedTimeOfTheHunt(FunctionalTester $I): void
    {
        $creator = $this->creator($I, 'createur1@test.com');
        /** @var TreasureHunt $hunt */
        $hunt = $I->grabEntityFromRepository(TreasureHunt::class, ['name' => 'Le secret de Barbe-Noire']);

        /** @var list<Participation> $finished */
        $finished = $I->grabEntitiesFromRepository(Participation::class, ['treasureHunt' => $hunt, 'status' => ParticipationStatus::Finished]);
        $times = array_filter(array_map(static fn (Participation $p): ?int => $p->getTotalTimeSeconds(), $finished), static fn (?int $t): bool => null !== $t);
        $I->assertNotEmpty($times);

        /** @var TreasureHuntRepository $repository */
        $repository = $I->grabService(TreasureHuntRepository::class);
        $rows = array_values(array_filter(
            $repository->findForMemberWithCounts($creator),
            static fn (array $row): bool => $row['hunt']->getId() === $hunt->getId(),
        ));

        $I->assertSame(min($times), $rows[0]['record']);
    }
}

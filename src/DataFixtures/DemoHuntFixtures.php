<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\ApiResource\RiddleAnswer;
use App\Entity\Attempt;
use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\Participation;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use App\Entity\RiddleProgress;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use App\Factory\AttemptFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * A hunt to play to the end during the defence, in the room. Every value of the hunt is written
 * here, no Faker, so the answers are known. Two players finished it before the defence. Loaded
 * after the other fixtures, so their Faker draws do not move.
 */
final class DemoHuntFixtures extends Fixture implements DependentFixtureInterface
{
    public const string NAME = 'Le coffre de la soutenance';
    public const string QR_CODE_TOKEN = 'DEMO-COFFRE';

    /** The English name of the city, refused at the first halte until a creator accepts it. */
    public const string OLD_SPELLING = 'Rheims';

    /** The defence room. Check it on a map the day before: a right click in Google Maps copies the coordinates. */
    public const string ROOM_LATITUDE = '49.24138889';
    public const string ROOM_LONGITUDE = '4.06280556';

    /** The GPS drifts inside buildings: keep a wide radius. */
    public const int ROOM_RADIUS_METERS = 150;

    private const int PENALTY_SECONDS = 30;

    public function getDependencies(): array
    {
        return [AppFixtures::class, CrewFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        // « Les Timoniers », so createur1@test.com sees the results in the back office.
        $creator = $manager->getRepository(User::class)->findOneBy(['email' => 'createur1@test.com']);
        $team = $manager->getRepository(Team::class)->findOneBy(['leader' => $creator]);
        if (null === $creator || null === $team) {
            throw new \LogicException('The demo hunt needs the team of createur1@test.com, loaded by AppFixtures.');
        }

        $hunt = new TreasureHunt()
            ->setName(self::NAME)
            ->setDescription('Quatre haltes sans quitter la salle : une réponse à écrire, un choix, un QR code caché et la salle elle-même.')
            ->setArea('Salle de soutenance')
            ->setDifficulty(HuntDifficulty::Easy)
            ->setEmblem(HuntEmblem::Book)
            ->setCreator($creator)
            ->setTeam($team)
            ->setStatus(TreasureHuntStatus::Published)
            ->setPublishedAt(new \DateTimeImmutable('-1 day'));
        $manager->persist($hunt);

        $this->addRiddle($manager, $hunt, 1, 'Dans quelle ville se trouve cet IUT ?', new FreeTextRiddle()
            ->setAcceptedAnswers(['Reims'])
            ->setCaseSensitive(false)
            ->setAccentSensitive(false));

        $this->addRiddle($manager, $hunt, 2, "Combien de types d'énigmes ce jeu propose-t-il ?", new ChoiceRiddle()
            ->setChoices([
                ['id' => 'a', 'label' => 'Deux'],
                ['id' => 'b', 'label' => 'Trois'],
                ['id' => 'c', 'label' => 'Quatre'],
                ['id' => 'd', 'label' => 'Cinq'],
            ])
            ->setCorrectChoiceIds(['c']));

        $this->addRiddle($manager, $hunt, 3, 'Un QR code est caché dans la salle. Trouve-le et scanne-le.', new QrCodeRiddle()
            ->setExpectedToken(self::QR_CODE_TOKEN));

        $this->addRiddle($manager, $hunt, 4, 'Dernière halte : rejoins la salle de soutenance.', new GeoRiddle()
            ->setLatitude(self::ROOM_LATITUDE)
            ->setLongitude(self::ROOM_LONGITUDE)
            ->setRadiusMeter(self::ROOM_RADIUS_METERS));

        $this->playedBefore($manager, $hunt, 'Chloé', 'Mercier', '-20 hours', [95, 40, 180, 150]);
        $this->playedBefore($manager, $hunt, 'Lucas', 'Fabre', '-17 hours', [140, 55, 240, 200]);

        $manager->flush();
    }

    /**
     * A game finished before the defence, where « Rheims » was refused at the first halte. With
     * the run of the defence, three players will have written it: enough for the results page
     * to suggest accepting it.
     *
     * @param list<int> $solvingSeconds the seconds each halte took, in course order
     */
    private function playedBefore(ObjectManager $manager, TreasureHunt $hunt, string $firstName, string $lastName, string $startedAt, array $solvingSeconds): void
    {
        $unlockedAt = new \DateTimeImmutable($startedAt);
        $participation = new Participation()
            ->setParticipant(UserFactory::createOne(['firstName' => $firstName, 'lastName' => $lastName]))
            ->setTreasureHunt($hunt)
            ->setStatus(ParticipationStatus::Finished)
            ->setStartedAt($unlockedAt);
        $manager->persist($participation);

        $rightAnswers = $this->rightAnswers();
        $solvedAt = $unlockedAt;
        foreach ($hunt->getRiddles()->getValues() as $index => $riddle) {
            $solvedAt = $unlockedAt->modify(\sprintf('+%d seconds', $solvingSeconds[$index]));
            $progress = new RiddleProgress()
                ->setRiddle($riddle)
                ->setUnlockedAt($unlockedAt)
                ->setSolvedAt($solvedAt)
                ->setAttemptCount(1)
                ->setPenaltySeconds(0);
            $participation->addProgress($progress);
            $manager->persist($progress);

            if (0 === $index) {
                $this->attempt($manager, $progress, AttemptFactory::text(self::OLD_SPELLING), false, $unlockedAt->modify('+30 seconds'));
                $progress->setAttemptCount(2)->setPenaltySeconds(self::PENALTY_SECONDS);
            }
            $this->attempt($manager, $progress, $rightAnswers[$index], true, $solvedAt);

            $unlockedAt = $solvedAt->modify('+90 seconds');
        }

        $participation
            ->setFinishedAt($solvedAt)
            ->setTotalTimeSeconds($participation->elapsedSeconds($solvedAt));
    }

    /**
     * The right answer of each halte, in course order, as the API stores it in an attempt.
     *
     * @return list<string>
     */
    private function rightAnswers(): array
    {
        $choice = new RiddleAnswer();
        $choice->choiceIds = ['c'];
        $poster = new RiddleAnswer();
        $poster->token = self::QR_CODE_TOKEN;
        $room = new RiddleAnswer();
        $room->latitude = (float) self::ROOM_LATITUDE;
        $room->longitude = (float) self::ROOM_LONGITUDE;

        return [AttemptFactory::text('Reims'), $choice->summary(), $poster->summary(), $room->summary()];
    }

    private function attempt(ObjectManager $manager, RiddleProgress $progress, string $answer, bool $correct, \DateTimeImmutable $submittedAt): void
    {
        $attempt = new Attempt()
            ->setRiddleProgress($progress)
            ->setSubmittedAnswer($answer)
            ->setCorrect($correct)
            ->setSubmittedAt($submittedAt);
        $manager->persist($attempt);
    }

    private function addRiddle(ObjectManager $manager, TreasureHunt $hunt, int $order, string $question, Riddle $riddle): void
    {
        $riddle
            ->setOrderInHunt($order)
            ->setQuestion($question)
            ->setPenaltySeconds(self::PENALTY_SECONDS)
            ->setPlaceName('Salle de soutenance');
        $hunt->addRiddle($riddle);
        $manager->persist($riddle);
    }
}

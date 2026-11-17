<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\QrCodeRiddle;
use App\Entity\Riddle;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\TreasureHuntStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * A hunt to play to the end during the defence, in the room. Every value is written here, no
 * Faker, so the answers are known. Loaded after the other fixtures, so their Faker draws do not move.
 */
final class DemoHuntFixtures extends Fixture implements DependentFixtureInterface
{
    public const string NAME = 'Le coffre de la soutenance';
    public const string QR_CODE_TOKEN = 'DEMO-COFFRE';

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

        $manager->flush();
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

<?php

namespace App\DataFixtures;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\QrCodeRiddle;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\TreasureHuntStatus;
use App\Factory\ChoiceRiddleFactory;
use App\Factory\FreeTextRiddleFactory;
use App\Factory\GeoRiddleFactory;
use App\Factory\QrCodeRiddleFactory;
use App\Factory\TeamFactory;
use App\Factory\TreasureHuntFactory;
use App\Factory\UserFactory;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    use WritesHaltes;

    public const string DEMO_PLAYER = 'demo-player';
    public const string CREW_HUNT = 'crew-hunt';
    public const string SECOND_HUNT = 'second-hunt';

    private const array CAFETERIA = ['Cafétéria de l’IUT', '49.2406896', '4.0620086'];
    private const array AMPHI_C10 = ['Amphithéâtre C10', '49.2407137', '4.0612554'];
    private const array BUILDING_U = ['Bâtiment U de l’IUT', '49.2398941', '4.0620435'];
    private const array ROULIERS_CAR_PARK = ['Parking du chemin des Rouliers', '49.2409784', '4.0627463'];

    public function __construct(
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $participant = new User();
        $participant->setEmail('joueur@test.com');
        $participant->setFirstName('test');
        $participant->setLastName('Test');
        $participant->setPassword($this->passwordHasher->hashPassword($participant, 'azerty'));
        $manager->persist($participant);
        $this->addReference(self::DEMO_PLAYER, $participant);

        $designer1 = UserFactory::createOne(['email' => 'createur1@test.com']);
        $team1 = TeamFactory::createOne(['leader' => $designer1]);

        $designer2 = UserFactory::createOne(['email' => 'createur2@test.com']);
        $team2 = TeamFactory::createOne(['leader' => $designer2]);

        // The names are written, not drawn: the riddles no longer go through Faker, so its draws moved.
        $publishedHunt1 = TreasureHuntFactory::createOne([
            'name' => 'Le secret de Barbe-Noire',
            'description' => 'Barbe-Noire a semé son secret entre les salles de l’IUT, autour du bâtiment M. Quatre haltes le temps d’une pause : la cafétéria, un amphi, le bâtiment U et le parking.',
            'creator' => $designer1,
            'team' => $team1,
            'status' => TreasureHuntStatus::Published,
            'publishedAt' => new \DateTimeImmutable('-16 days'),
            'area' => 'Bâtiment M',
            'difficulty' => HuntDifficulty::Easy,
            'emblem' => HuntEmblem::Crown,
        ]);
        $this->addReference(self::CREW_HUNT, $publishedHunt1);
        $this->writeBarbeNoire($manager, $publishedHunt1);

        $publishedHunt2 = TreasureHuntFactory::createOne([
            'name' => 'La carte du vieux phare',
            'creator' => $designer2,
            'team' => $team2,
            'status' => TreasureHuntStatus::Published,
            'area' => 'Bibliothèque universitaire',
            'difficulty' => HuntDifficulty::Hard,
            'emblem' => HuntEmblem::Lighthouse,
        ]);
        $this->addReference(self::SECOND_HUNT, $publishedHunt2);
        FreeTextRiddleFactory::createOne(['treasureHunt' => $publishedHunt2]);
        ChoiceRiddleFactory::createOne(['treasureHunt' => $publishedHunt2]);
        QrCodeRiddleFactory::createOne(['treasureHunt' => $publishedHunt2]);
        GeoRiddleFactory::createOne(['treasureHunt' => $publishedHunt2]);

        TreasureHuntFactory::createOne([
            'name' => 'La carte du galion englouti',
            'description' => 'Un galion a sombré devant l’IUT avec toute sa cargaison. La chasse s’écrit encore : ses haltes arrivent.',
            'creator' => $designer1,
            'team' => $team1,
            'status' => TreasureHuntStatus::Draft,
            'area' => 'Parvis de l’IUT',
            'emblem' => HuntEmblem::Anchor,
        ]);

        $manager->flush();
    }

    /**
     * The penalties and time limits are the ones the games of CrewFixtures were timed with.
     */
    private function writeBarbeNoire(ObjectManager $manager, TreasureHunt $hunt): void
    {
        $this->halte(
            $manager,
            $hunt,
            new FreeTextRiddle()
                ->setAcceptedAnswers(['Café', 'Un café'])
                ->setCaseSensitive(false)
                ->setAccentSensitive(false),
            'Barbe-Noire ne prenait jamais la mer sans sa boisson noire, servie brûlante à la cafétéria. Laquelle ?',
            self::CAFETERIA,
            penaltySeconds: 60,
            timeLimitSeconds: 900,
        );

        $this->halte(
            $manager,
            $hunt,
            new ChoiceRiddle()
                ->setChoices([
                    ['id' => 'a', 'label' => 'Le quartier-maître'],
                    ['id' => 'b', 'label' => 'Le mousse'],
                    ['id' => 'c', 'label' => 'Le coq'],
                    ['id' => 'd', 'label' => 'La vigie'],
                ])
                ->setCorrectChoiceIds(['a']),
            'Dans l’amphi C10, le capitaine fait l’appel. Qui commande à bord pendant qu’il dort ?',
            self::AMPHI_C10,
            penaltySeconds: 120,
        );

        $this->halte(
            $manager,
            $hunt,
            new GeoRiddle()
                ->setLatitude(self::BUILDING_U[1])
                ->setLongitude(self::BUILDING_U[2])
                ->setRadiusMeter(30),
            'La carte de Barbe-Noire marque d’une croix l’entrée du bâtiment U. Rends-toi devant.',
            self::BUILDING_U,
            penaltySeconds: 120,
        );

        $this->halte(
            $manager,
            $hunt,
            new QrCodeRiddle()->setExpectedToken('KR4TBX7QHM2ZPW9CNDV3'),
            'Le secret est cloué au parking du chemin des Rouliers, sur une affiche à tête de mort. Scanne son QR code.',
            self::ROULIERS_CAR_PARK,
            penaltySeconds: 60,
            timeLimitSeconds: 600,
        );
    }
}

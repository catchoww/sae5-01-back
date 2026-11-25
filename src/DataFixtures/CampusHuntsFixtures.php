<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\QrCodeRiddle;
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
 * Two hunts of Les Cartographes across the campus, written by hand: each halte has a place, so
 * the riddle screen draws its zone. Loaded after the defence hunt, so the ids before them stay.
 */
final class CampusHuntsFixtures extends Fixture implements DependentFixtureInterface
{
    use WritesHaltes;

    public const string COMPASS_HUNT = 'compass-hunt';
    public const string WATCHTOWER_HUNT = 'watchtower-hunt';

    private const array BUILDING_11 = ['Bâtiment 11', '49.2418127', '4.0629653'];
    private const array BUILDING_10 = ['Bâtiment 10', '49.2423976', '4.0629067'];
    private const array BUILDING_8 = ['Bâtiment 8', '49.2426867', '4.0646564'];
    private const array SCIENCES = ['UFR Sciences exactes et naturelles', '49.2427471', '4.0653949'];
    private const array BUILDING_24 = ['Bâtiment 24', '49.2448586', '4.0644100'];

    private const array BUILDING_18 = ['Bâtiment 18, aile gauche', '49.2420516', '4.0656317'];
    private const array BUILDING_5_TER = ['Bâtiment 5 ter', '49.2443651', '4.0668759'];
    private const array BUILDING_15 = ['Bâtiment 15', '49.2439607', '4.0694114'];
    private const array EISINE_CAR_PARK = ['Parking de l’EiSINe', '49.2431709', '4.0683460'];
    private const array EISINE = ['EiSINe, bâtiment 25', '49.2442849', '4.0683295'];

    public function getDependencies(): array
    {
        return [AppFixtures::class, DemoHuntFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $creator = $manager->getRepository(User::class)->findOneBy(['email' => 'createur2@test.com']);
        $team = $manager->getRepository(Team::class)->findOneBy(['leader' => $creator]);
        if (null === $creator || null === $team) {
            throw new \LogicException('The campus hunts need the team of createur2@test.com, loaded by AppFixtures.');
        }

        $compass = $this->hunt($manager, $creator, $team, '-9 days')
            ->setName('La boussole des corsaires')
            ->setDescription('Une boussole qui n’indique que le nord, et cinq haltes à travers le campus pour trouver ce qu’elle cache. Deux d’entre elles demandent d’aller sur place.')
            ->setArea('Campus du Moulin de la Housse')
            ->setDifficulty(HuntDifficulty::Medium)
            ->setEmblem(HuntEmblem::Compass);
        $this->writeCompass($manager, $compass);
        $this->addReference(self::COMPASS_HUNT, $compass);

        $watchtower = $this->hunt($manager, $creator, $team, '-7 days')
            ->setName('Le butin de la tour de guet')
            ->setDescription('Du haut de la tour de guet, la vigie a vu où les pirates ont enterré leur butin. Cinq haltes côté EiSINe, des questions de marin et un QR code à dénicher.')
            ->setArea('Est du campus, côté EiSINe')
            ->setDifficulty(HuntDifficulty::Hard)
            ->setEmblem(HuntEmblem::Tower);
        $this->writeWatchtower($manager, $watchtower);
        $this->addReference(self::WATCHTOWER_HUNT, $watchtower);

        $manager->flush();
    }

    private function hunt(ObjectManager $manager, User $creator, Team $team, string $publishedAt): TreasureHunt
    {
        $hunt = new TreasureHunt()
            ->setCreator($creator)
            ->setTeam($team)
            ->setStatus(TreasureHuntStatus::Published)
            ->setPublishedAt(new \DateTimeImmutable($publishedAt));
        $manager->persist($hunt);

        return $hunt;
    }

    private function writeCompass(ObjectManager $manager, TreasureHunt $hunt): void
    {
        $this->halte(
            $manager,
            $hunt,
            new FreeTextRiddle()
                ->setAcceptedAnswers(['Nord', 'Le nord'])
                ->setCaseSensitive(false)
                ->setAccentSensitive(false),
            'La boussole des corsaires n’indique qu’une direction, et ce n’est pas le sud. Laquelle ?',
            self::BUILDING_11,
            penaltySeconds: 60,
        );

        $this->halte(
            $manager,
            $hunt,
            new GeoRiddle()
                ->setLatitude(self::BUILDING_10[1])
                ->setLongitude(self::BUILDING_10[2])
                ->setRadiusMeter(30),
            'L’aiguille s’affole et pointe le bâtiment 10. Suis-la jusqu’à sa porte.',
            self::BUILDING_10,
            penaltySeconds: 60,
        );

        $this->halte(
            $manager,
            $hunt,
            new ChoiceRiddle()
                ->setChoices([
                    ['id' => 'a', 'label' => 'Le sextant'],
                    ['id' => 'b', 'label' => 'La longue-vue'],
                    ['id' => 'c', 'label' => 'Le cabestan'],
                    ['id' => 'd', 'label' => 'Le loch'],
                ])
                ->setCorrectChoiceIds(['a']),
            'Quel instrument les corsaires pointaient-ils vers le soleil pour savoir où ils étaient ?',
            self::BUILDING_8,
            penaltySeconds: 90,
            timeLimitSeconds: 300,
        );

        $this->halte(
            $manager,
            $hunt,
            new FreeTextRiddle()
                ->setAcceptedAnswers(['Ouest'])
                ->setCaseSensitive(false)
                ->setAccentSensitive(false),
            'Nord, est, sud : quel point cardinal manque à la rose des vents ?',
            self::SCIENCES,
            penaltySeconds: 60,
        );

        $this->halte(
            $manager,
            $hunt,
            new GeoRiddle()
                ->setLatitude(self::BUILDING_24[1])
                ->setLongitude(self::BUILDING_24[2])
                ->setRadiusMeter(30),
            'Le trésor dort au nord du campus, au pied du bâtiment 24. Rejoins-le avant les autres.',
            self::BUILDING_24,
            penaltySeconds: 120,
            timeLimitSeconds: 900,
        );
    }

    private function writeWatchtower(ObjectManager $manager, TreasureHunt $hunt): void
    {
        $this->halte(
            $manager,
            $hunt,
            new ChoiceRiddle()
                ->setChoices([
                    ['id' => 'a', 'label' => 'Dans le nid-de-pie'],
                    ['id' => 'b', 'label' => 'Dans la cale'],
                    ['id' => 'c', 'label' => 'Sur la dunette'],
                    ['id' => 'd', 'label' => 'Au cabestan'],
                ])
                ->setCorrectChoiceIds(['a']),
            'Du haut de la tour de guet, la vigie crie « Terre ! ». Où se tient-elle sur un navire ?',
            self::BUILDING_18,
            penaltySeconds: 90,
            timeLimitSeconds: 300,
        );

        $this->halte(
            $manager,
            $hunt,
            new QrCodeRiddle()->setExpectedToken('TG5MW9XKQ2RZH7PCBN4V'),
            'Une affiche à tête de mort est collée près de l’entrée du bâtiment 5 ter. Scanne-la avant les autres.',
            self::BUILDING_5_TER,
            penaltySeconds: 60,
        );

        $this->halte(
            $manager,
            $hunt,
            new FreeTextRiddle()
                ->setAcceptedAnswers(['Trou', 'Un trou', 'Le trou'])
                ->setCaseSensitive(false)
                ->setAccentSensitive(false),
            'Plus on m’enlève de terre, plus je deviens grand. Qui suis-je ?',
            self::BUILDING_15,
            penaltySeconds: 120,
            timeLimitSeconds: 600,
        );

        $this->halte(
            $manager,
            $hunt,
            new ChoiceRiddle()
                ->setChoices([
                    ['id' => 'a', 'label' => 'Le Jolly Roger'],
                    ['id' => 'b', 'label' => 'Le pavillon rouge'],
                    ['id' => 'c', 'label' => 'L’Union Jack'],
                    ['id' => 'd', 'label' => 'Le pavillon blanc'],
                ])
                ->setCorrectChoiceIds(['a', 'b']),
            'Quels pavillons un navire pirate pouvait-il hisser ? Plusieurs réponses sont bonnes.',
            self::EISINE_CAR_PARK,
            penaltySeconds: 120,
        );

        $this->halte(
            $manager,
            $hunt,
            new GeoRiddle()
                ->setLatitude(self::EISINE[1])
                ->setLongitude(self::EISINE[2])
                ->setRadiusMeter(25),
            'La vigie a repéré le butin au pied du bâtiment 25. Va le chercher.',
            self::EISINE,
            penaltySeconds: 120,
        );
    }
}

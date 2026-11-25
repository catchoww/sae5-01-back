<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\ChoiceRiddle;
use App\Entity\FreeTextRiddle;
use App\Entity\GeoRiddle;
use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\HuntDifficulty;
use App\Enum\HuntEmblem;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * A hunt of Les Timoniers played last month, then archived: the players no longer see it, but its
 * results stay in the back office.
 */
final class ArchivedHuntFixtures extends Fixture implements DependentFixtureInterface
{
    use PlaysHunts;
    use WritesHaltes;

    public const string NAME = 'Le trésor de l’île sans nom';

    private const array RESTAURANT = ['Restaurant universitaire', '49.2419360', '4.0604116'];
    private const array BUS_STOP = ['Arrêt de bus Moulin de la Housse', '49.2420193', '4.0616393'];
    private const array BUILDING_V = ['Bâtiment V de l’IUT', '49.2399641', '4.0630346'];

    public function getDependencies(): array
    {
        return [AppFixtures::class, LeaderboardFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $creator = $manager->getRepository(User::class)->findOneBy(['email' => 'createur1@test.com']);
        $team = $manager->getRepository(Team::class)->findOneBy(['leader' => $creator]);
        if (null === $creator || null === $team) {
            throw new \LogicException('The archived hunt needs the team of createur1@test.com, loaded by AppFixtures.');
        }

        $hunt = new TreasureHunt()
            ->setName(self::NAME)
            ->setDescription('Une île que personne n’a su nommer, trois haltes entre le restaurant universitaire et l’IUT, et un trésor à remonter avant la fin du déjeuner.')
            ->setArea('Restaurant universitaire')
            ->setDifficulty(HuntDifficulty::Medium)
            ->setEmblem(HuntEmblem::Anchor)
            ->setCreator($creator)
            ->setTeam($team)
            ->setStatus(TreasureHuntStatus::Published)
            ->setPublishedAt(new \DateTimeImmutable('-45 days'));
        $manager->persist($hunt);
        $this->writeHaltes($manager, $hunt);
        $manager->flush();

        $this->play($manager, $hunt, $this->player($manager, 'Clara', 'Brun'), null, '-38 days 12:15', [150, 120, 240], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Adam', 'Renaud'), null, '-38 days 12:20', [190, 150, 300], ParticipationStatus::Finished, [0 => ['Cuillère']]);
        $this->play($manager, $hunt, $this->player($manager, 'Lou', 'Picard'), null, '-37 days 13:00', [170, 100, 260], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Mathis', 'Leclerc'), null, '-36 days 12:40', [210, 140, 280], ParticipationStatus::Finished, [1 => 1]);
        $this->play($manager, $hunt, $this->player($manager, 'Raphaël', 'Morel'), null, '-35 days 18:00', [160, 130, 230], ParticipationStatus::Finished);
        $this->play($manager, $hunt, $this->player($manager, 'Anna', 'Robin'), null, '-34 days 12:30', [260, null], ParticipationStatus::Abandoned);

        $hunt->archive();
        $manager->flush();
    }

    private function writeHaltes(ObjectManager $manager, TreasureHunt $hunt): void
    {
        $this->halte(
            $manager,
            $hunt,
            new FreeTextRiddle()
                ->setAcceptedAnswers(['Fourchette', 'Une fourchette', 'La fourchette'])
                ->setCaseSensitive(false)
                ->setAccentSensitive(false),
            'J’ai des dents mais je ne mords jamais, et on me trouve sur chaque plateau du restaurant universitaire. Qui suis-je ?',
            self::RESTAURANT,
            penaltySeconds: 60,
        );

        $this->halte(
            $manager,
            $hunt,
            new ChoiceRiddle()
                ->setChoices([
                    ['id' => 'a', 'label' => 'Un'],
                    ['id' => 'b', 'label' => 'Dix'],
                    ['id' => 'c', 'label' => 'Cent'],
                    ['id' => 'd', 'label' => 'Mille'],
                ])
                ->setCorrectChoiceIds(['a']),
            'Pour quitter l’île, il faut le bon bateau. À combien de nœuds file un navire qui parcourt un mille marin par heure ?',
            self::BUS_STOP,
            penaltySeconds: 60,
        );

        $this->halte(
            $manager,
            $hunt,
            new GeoRiddle()
                ->setLatitude(self::BUILDING_V[1])
                ->setLongitude(self::BUILDING_V[2])
                ->setRadiusMeter(30),
            'L’ancre a été jetée devant le bâtiment V de l’IUT. Rejoins-la pour remonter le trésor.',
            self::BUILDING_V,
            penaltySeconds: 60,
        );
    }
}

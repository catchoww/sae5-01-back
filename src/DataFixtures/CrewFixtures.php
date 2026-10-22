<?php

namespace App\DataFixtures;

use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\User;
use App\Factory\UserFactory;
use App\Service\JoinCodeGenerator;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * The demo crews and their members. « Les Vigies » is a crew that has not played yet.
 */
class CrewFixtures extends Fixture implements DependentFixtureInterface
{
    public const string ECUMEURS_JOIN_CODE = 'ECUMEURS';

    public function __construct(
        private readonly JoinCodeGenerator $joinCodeGenerator,
    ) {
    }

    public function getDependencies(): array
    {
        return [AppFixtures::class];
    }

    public function load(ObjectManager $manager): void
    {
        $demoPlayer = $this->getReference(AppFixtures::DEMO_PLAYER, User::class);

        $ecumeurs = $this->crew($manager, 'Les Écumeurs', self::ECUMEURS_JOIN_CODE);
        $this->member($manager, $ecumeurs, 'Lina', 'Moreau');
        $this->member($manager, $ecumeurs, 'Tom', 'Garnier');
        $this->join($manager, $ecumeurs, $demoPlayer, '-3 days');

        $quartDeNuit = $this->crew($manager, 'Quart de Nuit', $this->joinCodeGenerator->generate());
        $this->member($manager, $quartDeNuit, 'Inès', 'Roux');
        $this->member($manager, $quartDeNuit, 'Malo', 'Petit');
        $this->member($manager, $quartDeNuit, 'Noé', 'Lambert');
        $this->member($manager, $quartDeNuit, 'Sacha', 'Girard');

        $vigies = $this->crew($manager, 'Les Vigies', $this->joinCodeGenerator->generate());
        $this->join($manager, $vigies, $demoPlayer, '-2 days');
        $this->member($manager, $vigies, 'Hugo', 'Leroy');

        $manager->flush();
    }

    private function crew(ObjectManager $manager, string $name, string $joinCode): Crew
    {
        $crew = new Crew();
        $crew->setName($name);
        $crew->setJoinCode($joinCode);
        $crew->setCreatedAt(new \DateTimeImmutable('-14 days'));
        $manager->persist($crew);

        return $crew;
    }

    private function member(ObjectManager $manager, Crew $crew, string $firstName, string $lastName): User
    {
        $member = UserFactory::createOne(['firstName' => $firstName, 'lastName' => $lastName]);
        $this->join($manager, $crew, $member, '-12 days');

        return $member;
    }

    private function join(ObjectManager $manager, Crew $crew, User $member, string $joinedAt): void
    {
        $membership = new CrewMembership();
        $membership->setCrew($crew);
        $membership->setMember($member);
        $membership->setJoinedAt(new \DateTimeImmutable($joinedAt));
        $manager->persist($membership);
    }
}

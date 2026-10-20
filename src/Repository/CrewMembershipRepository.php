<?php

namespace App\Repository;

use App\Entity\Crew;
use App\Entity\CrewMembership;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CrewMembership>
 */
class CrewMembershipRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CrewMembership::class);
    }

    /**
     * @return list<CrewMembership> oldest member first
     */
    public function findInCrew(Crew $crew): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('u')
            ->join('m.member', 'u')
            ->where('m.crew = :crew')
            ->setParameter('crew', $crew)
            ->orderBy('m.joinedAt')
            ->getQuery()
            ->getResult();
    }

    /**
     * Every membership of every crew the player belongs to, in one query.
     *
     * @return list<CrewMembership> by crew name, then oldest member first
     */
    public function findInCrewsOf(User $player): array
    {
        return $this->createQueryBuilder('m')
            ->addSelect('c', 'u')
            ->join('m.crew', 'c')
            ->join('m.member', 'u')
            ->where('c.id IN (SELECT IDENTITY(own.crew) FROM '.CrewMembership::class.' own WHERE own.member = :player)')
            ->setParameter('player', $player)
            ->orderBy('c.name')
            ->addOrderBy('m.joinedAt')
            ->getQuery()
            ->getResult();
    }
}

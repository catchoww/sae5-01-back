<?php

namespace App\Repository;

use App\Entity\RiddleProgress;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RiddleProgress>
 */
class RiddleProgressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RiddleProgress::class);
    }

    //    /**
    //     * @return RiddleProgress[] Returns an array of RiddleProgress objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?RiddleProgress
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * The latest riddles solved in the hunts of the member's teams, newest first, with the rank of
     * the riddle in its hunt. The answer that finishes a hunt is left out: it is the treasure found.
     *
     * @return list<array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string, halte: int|string}>
     */
    public function findLatestSolvesFor(User $member, int $limit): array
    {
        /** @var list<array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string, halte: int|string}> $rows */
        $rows = $this->createQueryBuilder('rp')
            ->select('rp.solvedAt AS happenedAt', 'u.firstName', 'u.lastName', 'c.name AS crewName', 'h.name AS huntName')
            ->addSelect('(SELECT COUNT(r2.id) FROM App\Entity\Riddle r2 WHERE r2.treasureHunt = h AND r2.orderInHunt <= r.orderInHunt) AS halte')
            ->innerJoin('rp.riddle', 'r')
            ->innerJoin('rp.participation', 'p')
            ->innerJoin('p.participant', 'u')
            ->leftJoin('p.crew', 'c')
            ->innerJoin('p.treasureHunt', 'h')
            ->innerJoin('h.team', 't')
            ->innerJoin('t.members', 'm')
            ->where('m = :member')
            ->andWhere('rp.solvedAt IS NOT NULL')
            ->andWhere('p.finishedAt IS NULL OR rp.solvedAt <> p.finishedAt')
            ->setParameter('member', $member)
            ->orderBy('rp.solvedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return $rows;
    }
}

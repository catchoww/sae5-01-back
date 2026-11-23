<?php

namespace App\Repository;

use App\Entity\Attempt;
use App\Entity\Riddle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Attempt>
 */
class AttemptRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Attempt::class);
    }

    //    /**
    //     * @return Attempt[] Returns an array of Attempt objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('a.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Attempt
    //    {
    //        return $this->createQueryBuilder('a')
    //            ->andWhere('a.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * Every answer sent to the riddle, with the participation that sent it, oldest first.
     *
     * @return list<array{submittedAnswer: string, participationId: int}>
     */
    public function findAnswersTo(Riddle $riddle): array
    {
        /** @var list<array{submittedAnswer: string, participationId: int|string}> $rows */
        $rows = $this->createQueryBuilder('a')
            ->select('a.submittedAnswer', 'IDENTITY(rp.participation) AS participationId')
            ->innerJoin('a.riddleProgress', 'rp')
            ->where('rp.riddle = :riddle')
            ->setParameter('riddle', $riddle)
            ->orderBy('a.submittedAt', 'ASC')
            ->addOrderBy('a.id', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'submittedAnswer' => $row['submittedAnswer'],
            'participationId' => (int) $row['participationId'],
        ], $rows);
    }
}

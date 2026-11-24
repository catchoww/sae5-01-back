<?php

namespace App\Repository;

use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Ranking\ParticipationResult;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Query\Expr\Join;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Participation>
 */
class ParticipationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Participation::class);
    }

    //    /**
    //     * @return Participation[] Returns an array of Participation objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('p.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Participation
    //    {
    //        return $this->createQueryBuilder('p')
    //            ->andWhere('p.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    /**
     * Number of hunts the player has finished, which the front shows as seals.
     */
    public function countFinishedBy(User $participant): int
    {
        return $this->count([
            'participant' => $participant,
            'status' => ParticipationStatus::Finished,
        ]);
    }

    /**
     * What the profile shows of the player, in one query: the hunts finished (the seals), the
     * riddles solved over every participation, abandoned ones included, the time of the finished
     * hunts, and the best place in them, null before the first one.
     *
     * The place follows the leaderboard (time, then arrival) without the crews: a faster crew does
     * not push the player down.
     *
     * @return array{seals: int, riddlesSolved: int, bestRank: ?int, totalTimeSeconds: int}
     */
    public function statsOf(User $player): array
    {
        $ahead = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(q.id)')
            ->from(Participation::class, 'q')
            ->where('q.treasureHunt = p.treasureHunt')
            ->andWhere('q.status = :finished')
            ->andWhere('(q.totalTimeSeconds < p.totalTimeSeconds OR (q.totalTimeSeconds = p.totalTimeSeconds AND q.finishedAt < p.finishedAt))')
            ->getDQL();
        $solved = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(rp.id)')
            ->from(Participation::class, 'played')
            ->join('played.progress', 'rp')
            ->where('played.participant = u')
            ->andWhere('rp.solvedAt IS NOT NULL')
            ->getDQL();

        // One line per finished hunt, or a single empty one before the first: DQL takes no subquery
        // inside an aggregate, so the lines are added up here.
        /** @var non-empty-list<array{id: ?int, totalTimeSeconds: ?int, ahead: int|string, riddlesSolved: int|string}> $rows */
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('p.id', 'p.totalTimeSeconds')
            ->addSelect(\sprintf('(%s) AS ahead', $ahead), \sprintf('(%s) AS riddlesSolved', $solved))
            ->from(User::class, 'u')
            ->leftJoin('u.participations', 'p', Join::WITH, 'p.status = :finished')
            ->where('u = :player')
            ->setParameter('player', $player)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->getQuery()
            ->getArrayResult();

        $finished = array_filter($rows, static fn (array $row): bool => null !== $row['id']);
        $ranks = array_map(static fn (array $row): int => (int) $row['ahead'] + 1, $finished);

        return [
            'seals' => \count($finished),
            'riddlesSolved' => (int) $rows[0]['riddlesSolved'],
            'bestRank' => [] === $ranks ? null : min($ranks),
            'totalTimeSeconds' => (int) array_sum(array_column($finished, 'totalTimeSeconds')),
        ];
    }

    /**
     * Distinct players who joined at least one of the hunts the creator made.
     */
    public function countPlayersOfHuntsCreatedBy(User $creator): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(DISTINCT u.id)')
            ->join('p.participant', 'u')
            ->join('p.treasureHunt', 'h')
            ->where('h.creator = :creator')
            ->setParameter('creator', $creator)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The player's participations, newest first, with all that GET /api/me/participations reads of
     * them, in two queries however many there are.
     *
     * @return list<Participation>
     */
    public function findPlayedBy(User $player): array
    {
        /** @var list<Participation> $participations */
        $participations = $this->withHuntAndRiddles()
            ->addSelect('c')
            ->leftJoin('p.crew', 'c')
            ->where('p.participant = :player')
            ->orderBy('p.startedAt', 'DESC')
            ->setParameter('player', $player)
            ->getQuery()
            ->getResult();
        if ([] === $participations) {
            return [];
        }

        // The progress comes in a second query: joined to the first one, every riddle of the hunt
        // would come back once per riddle opened. The participations are already loaded, this only
        // fills their progress.
        $this->createQueryBuilder('p')
            ->addSelect('rp')
            ->leftJoin('p.progress', 'rp')
            ->where('p.participant = :player')
            ->setParameter('player', $player)
            ->getQuery()
            ->getResult();

        return $participations;
    }

    /**
     * Every participation of the hunt, in the order shared by the players' leaderboard and the
     * creators' results: the finished ones by time, ties to the first arrived, then the others by
     * riddles solved, then start date, the never-started ones last.
     *
     * @return list<ParticipationResult>
     */
    public function findResultsForHunt(TreasureHunt $hunt): array
    {
        $rows = $this->createQueryBuilder('p')
            ->select('p.id', 'p.status', 'p.startedAt', 'p.finishedAt', 'p.totalTimeSeconds')
            ->addSelect('u.id AS playerId', 'u.firstName', 'u.lastName', 'c.id AS crewId', 'c.name AS crewName')
            ->addSelect('COUNT(rp.solvedAt) AS solvedRiddles', 'COALESCE(SUM(rp.penaltySeconds), 0) AS penaltySeconds')
            ->addSelect('CASE WHEN p.status = :finished THEN 0 WHEN p.startedAt IS NULL THEN 2 ELSE 1 END AS HIDDEN progressGroup')
            ->join('p.participant', 'u')
            ->leftJoin('p.crew', 'c')
            ->leftJoin('p.progress', 'rp')
            ->where('p.treasureHunt = :hunt')
            ->groupBy('p.id', 'u.id', 'c.id')
            ->orderBy('progressGroup')
            ->addOrderBy('p.totalTimeSeconds')
            ->addOrderBy('p.finishedAt')
            ->addOrderBy('solvedRiddles', 'DESC')
            ->addOrderBy('p.startedAt')
            ->addOrderBy('p.id')
            ->setParameter('hunt', $hunt)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): ParticipationResult => new ParticipationResult(
            (int) $row['id'],
            $row['status'],
            $row['startedAt'],
            $row['finishedAt'],
            null === $row['totalTimeSeconds'] ? null : (int) $row['totalTimeSeconds'],
            (int) $row['playerId'],
            $row['firstName'],
            $row['lastName'],
            null === $row['crewId'] ? null : (int) $row['crewId'],
            $row['crewName'],
            (int) $row['solvedRiddles'],
            (int) $row['penaltySeconds'],
        ), $rows);
    }

    /**
     * The participation with its hunt and the hunt's riddles: its progress, read next, then costs
     * a single query, whatever the number of riddles opened.
     */
    public function findWithRiddles(int $id): ?Participation
    {
        /** @var Participation|null $participation */
        $participation = $this->withHuntAndRiddles()
            ->where('p.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult();

        return $participation;
    }

    /**
     * Players of the hunt, how many finished it, and the best time. Only a finished participation
     * has a total time, so the record is the smallest one.
     *
     * @return array{players: int, finishers: int, record: ?int}
     */
    public function summarizeHunt(TreasureHunt $hunt): array
    {
        /** @var array{players: int|string, finishers: int|string|null, record: int|string|null} $row */
        $row = $this->createQueryBuilder('p')
            ->select('COUNT(p.id) AS players')
            ->addSelect('SUM(CASE WHEN p.status = :finished THEN 1 ELSE 0 END) AS finishers')
            ->addSelect('MIN(p.totalTimeSeconds) AS record')
            ->where('p.treasureHunt = :hunt')
            ->setParameter('hunt', $hunt)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->getQuery()
            ->getSingleResult();

        return [
            'players' => (int) $row['players'],
            'finishers' => (int) $row['finishers'],
            'record' => null === $row['record'] ? null : (int) $row['record'],
        ];
    }

    /**
     * Riddles the player solved over all their participations, abandoned ones included.
     */
    public function countRiddlesSolvedBy(User $player): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(rp.id)')
            ->join('p.progress', 'rp')
            ->where('p.participant = :player')
            ->andWhere('rp.solvedAt IS NOT NULL')
            ->setParameter('player', $player)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function sumFinishedTimeOf(User $player): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.totalTimeSeconds), 0)')
            ->where('p.participant = :player')
            ->andWhere('p.status = :finished')
            ->setParameter('player', $player)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * The player's best place among the players of their finished hunts, null before the first one.
     * Same order as the leaderboard (time, then arrival), but the crews are left out: a faster crew
     * does not push the player down.
     */
    public function bestRankOf(User $player): ?int
    {
        $ahead = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(q.id)')
            ->from(Participation::class, 'q')
            ->where('q.treasureHunt = p.treasureHunt')
            ->andWhere('q.status = :finished')
            ->andWhere('(q.totalTimeSeconds < p.totalTimeSeconds OR (q.totalTimeSeconds = p.totalTimeSeconds AND q.finishedAt < p.finishedAt))')
            ->getDQL();

        /** @var array{ahead: int|string}|null $best */
        $best = $this->createQueryBuilder('p')
            ->select(\sprintf('(%s) AS ahead', $ahead))
            ->where('p.participant = :player')
            ->andWhere('p.status = :finished')
            ->orderBy('ahead')
            ->setMaxResults(1)
            ->setParameter('player', $player)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->getQuery()
            ->getOneOrNullResult();

        return null === $best ? null : (int) $best['ahead'] + 1;
    }

    /**
     * The distinct players of the hunts of the member's teams, and their finished participations.
     *
     * @return array{players: int, finishers: int}
     */
    public function countPlayersFor(User $member): array
    {
        /** @var array{players: int|string|null, finishers: int|string|null} $row */
        $row = $this->createQueryBuilder('p')
            ->select('COUNT(DISTINCT IDENTITY(p.participant)) AS players')
            ->addSelect('SUM(CASE WHEN p.status = :finished THEN 1 ELSE 0 END) AS finishers')
            ->innerJoin('p.treasureHunt', 'h')
            ->innerJoin('h.team', 't')
            ->innerJoin('t.members', 'm')
            ->where('m = :member')
            ->setParameter('finished', ParticipationStatus::Finished)
            ->setParameter('member', $member)
            ->getQuery()
            ->getSingleResult();

        return ['players' => (int) $row['players'], 'finishers' => (int) $row['finishers']];
    }

    /**
     * The latest participations started in the hunts of the member's teams, newest first.
     *
     * @return list<array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string}>
     */
    public function findLatestStartsFor(User $member, int $limit): array
    {
        /** @var list<array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string}> $rows */
        $rows = $this->activityOf($member)
            ->addSelect('p.startedAt AS happenedAt')
            ->andWhere('p.startedAt IS NOT NULL')
            ->orderBy('p.startedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return $rows;
    }

    /**
     * The latest participations finished in the hunts of the member's teams, newest first.
     *
     * @return list<array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string, totalTimeSeconds: ?int}>
     */
    public function findLatestFinishesFor(User $member, int $limit): array
    {
        /** @var list<array{happenedAt: \DateTimeImmutable, firstName: string, lastName: string, crewName: ?string, huntName: string, totalTimeSeconds: ?int}> $rows */
        $rows = $this->activityOf($member)
            ->addSelect('p.finishedAt AS happenedAt', 'p.totalTimeSeconds')
            ->andWhere('p.status = :finished')
            ->andWhere('p.finishedAt IS NOT NULL')
            ->setParameter('finished', ParticipationStatus::Finished)
            ->orderBy('p.finishedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getArrayResult();

        return $rows;
    }

    /**
     * The participations of the hunts of the member's teams, with what the dashboard shows of them.
     */
    private function activityOf(User $member): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->select('u.firstName', 'u.lastName', 'c.name AS crewName', 'h.name AS huntName')
            ->innerJoin('p.participant', 'u')
            ->leftJoin('p.crew', 'c')
            ->innerJoin('p.treasureHunt', 'h')
            ->innerJoin('h.team', 't')
            ->innerJoin('t.members', 'm')
            ->where('m = :member')
            ->setParameter('member', $member);
    }

    /**
     * Riddle has subclasses, so Doctrine cannot give a progress a lazy riddle: it loads each one
     * with its own query, unless the riddles of the hunt are already loaded.
     */
    private function withHuntAndRiddles(): QueryBuilder
    {
        return $this->createQueryBuilder('p')
            ->addSelect('h', 'r')
            ->join('p.treasureHunt', 'h')
            ->leftJoin('h.riddles', 'r');
    }
}

<?php

namespace App\Repository;

use App\Entity\Crew;
use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Ranking\CrewScore;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Crew>
 */
class CrewRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Crew::class);
    }

    /**
     * The crews of the hunt with at least one member who finished, best score first.
     *
     * @return list<CrewScore>
     */
    public function scoresForHunt(TreasureHunt $hunt): array
    {
        return $this->scores($this->scoreQuery()
            ->andWhere('p.treasureHunt = :hunt')
            ->having('SUM(CASE WHEN p.status = :finished THEN 1 ELSE 0 END) > 0')
            ->orderBy('totalTimeSeconds')
            ->addOrderBy('arrivedAt')
            ->setParameter('hunt', $hunt));
    }

    /**
     * Every hunt played with the crew, by name, even when no member has finished yet.
     *
     * @return list<CrewScore>
     */
    public function scoresOf(Crew $crew): array
    {
        return $this->scores($this->scoreQuery()
            ->andWhere('p.crew = :crew')
            ->orderBy('h.name')
            ->setParameter('crew', $crew));
    }

    /**
     * The scores of the crews the player played with, keyed by "crewId-huntId".
     *
     * @return array<string, CrewScore>
     */
    public function scoresOfTheCrewsPlayedBy(User $player): array
    {
        $scores = $this->scores($this->scoreQuery()
            ->andWhere('EXISTS (SELECT own.id FROM '.Participation::class.' own WHERE own.participant = :player AND own.crew = p.crew AND own.treasureHunt = p.treasureHunt)')
            ->setParameter('player', $player));

        $keyed = [];
        foreach ($scores as $score) {
            $keyed[$score->crewId.'-'.$score->huntId] = $score;
        }

        return $keyed;
    }

    /**
     * One row per crew and hunt, in one query. The crew comes from the participations, not from the
     * memberships: a member who left the crew after playing still counts.
     */
    private function scoreQuery(): QueryBuilder
    {
        return $this->getEntityManager()->createQueryBuilder()
            ->select('c.id AS crewId', 'c.name AS crewName', 'h.id AS huntId', 'h.name AS huntName')
            ->addSelect('AVG(CASE WHEN p.status = :finished THEN p.totalTimeSeconds ELSE NULL END) AS totalTimeSeconds')
            ->addSelect('SUM(CASE WHEN p.status = :finished THEN 1 ELSE 0 END) AS membersCounted')
            ->addSelect('SUM(CASE WHEN p.status = :finished THEN 0 ELSE 1 END) AS membersPlaying')
            ->addSelect('MAX(CASE WHEN p.status = :finished THEN p.finishedAt ELSE NULL END) AS arrivedAt')
            ->from(Participation::class, 'p')
            ->join('p.crew', 'c')
            ->join('p.treasureHunt', 'h')
            ->where('p.status <> :abandoned')
            ->groupBy('c.id', 'h.id')
            ->setParameter('finished', ParticipationStatus::Finished)
            ->setParameter('abandoned', ParticipationStatus::Abandoned);
    }

    /**
     * @return list<CrewScore>
     */
    private function scores(QueryBuilder $query): array
    {
        return array_map(static fn (array $row): CrewScore => new CrewScore(
            (int) $row['crewId'],
            $row['crewName'],
            (int) $row['huntId'],
            $row['huntName'],
            null === $row['totalTimeSeconds'] ? null : (int) round((float) $row['totalTimeSeconds']),
            (int) $row['membersCounted'],
            (int) $row['membersPlaying'],
            null === $row['arrivedAt'] ? null : new \DateTimeImmutable($row['arrivedAt']),
        ), $query->getQuery()->getArrayResult());
    }
}

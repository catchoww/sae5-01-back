<?php

namespace App\Repository;

use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Enum\ParticipationStatus;
use App\Enum\TreasureHuntStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TreasureHunt>
 */
class TreasureHuntRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TreasureHunt::class);
    }

    /**
     * Published hunts the player can join, newest first, each with its stats and the player's
     * participation status. Every count is a subquery: the whole list costs one SQL query.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findJoinableBy(User $player): array
    {
        return $this->joinableBy($player)->getQuery()->getArrayResult();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findOneJoinableBy(User $player, int $id): ?array
    {
        return $this->joinableBy($player)
            ->andWhere('h.id = :id')
            ->setParameter('id', $id)
            ->getQuery()
            ->getOneOrNullResult(AbstractQuery::HYDRATE_ARRAY);
    }

    private function joinableBy(User $player): QueryBuilder
    {
        return $this->createQueryBuilder('h')
            ->select('h.id', 'h.name', 'h.description', 'h.area', 'h.difficulty', 'h.emblem', 'h.emblemImagePath', 'h.publishedAt')
            ->addSelect('(SELECT COUNT(r.id) FROM App\Entity\Riddle r WHERE r.treasureHunt = h) AS riddlesCount')
            ->addSelect('(SELECT COUNT(p.id) FROM App\Entity\Participation p WHERE p.treasureHunt = h) AS players')
            ->addSelect('(SELECT COUNT(f.id) FROM App\Entity\Participation f WHERE f.treasureHunt = h AND f.status = :finished) AS finishers')
            ->addSelect('(SELECT MIN(b.totalTimeSeconds) FROM App\Entity\Participation b WHERE b.treasureHunt = h AND b.status = :finished) AS record')
            ->addSelect('(SELECT mine.status FROM App\Entity\Participation mine WHERE mine.treasureHunt = h AND mine.participant = :player) AS participationStatus')
            ->where('h.status = :published')

            ->andWhere('NOT EXISTS (SELECT t.id FROM App\Entity\Team t JOIN t.members m WHERE t.id = IDENTITY(h.team) AND m = :player)')
            ->setParameter('published', TreasureHuntStatus::Published)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->setParameter('player', $player)
            ->orderBy('h.publishedAt', 'DESC')
            ->addOrderBy('h.id', 'DESC');
    }

    /**
     * The hunts of the member's teams with their riddle and participant counts and their record,
     * the best finished time: one query. With a search, only the hunts whose name contains it.
     *
     * @return array<int, array{hunt: TreasureHunt, riddlesCount: int, participantsCount: int, record: ?int}>
     */
    public function findForMemberWithCounts(User $member, string $search = ''): array
    {
        $query = $this->createQueryBuilder('h')
            ->addSelect('t')
            ->addSelect('(SELECT COUNT(r.id) FROM App\Entity\Riddle r WHERE r.treasureHunt = h) AS riddlesCount')
            ->addSelect('(SELECT COUNT(p.id) FROM App\Entity\Participation p WHERE p.treasureHunt = h) AS participantsCount')
            ->addSelect('(SELECT MIN(f.totalTimeSeconds) FROM App\Entity\Participation f WHERE f.treasureHunt = h AND f.status = :finished) AS record')
            ->innerJoin('h.team', 't')
            ->innerJoin('t.members', 'm')
            ->where('m = :member')
            ->setParameter('member', $member)
            ->setParameter('finished', ParticipationStatus::Finished)
            ->orderBy('t.name', 'ASC')
            ->addOrderBy('h.name', 'ASC');

        $search = trim($search);
        if ('' !== $search) {
            // % and _ typed by the user are letters, not wildcards.
            $query->andWhere('LOWER(h.name) LIKE :search')
                ->setParameter('search', '%'.addcslashes(mb_strtolower($search), '%_\\').'%');
        }

        /** @var array<int, array{0: TreasureHunt, riddlesCount: int|string, participantsCount: int|string, record: int|string|null}> $rows */
        $rows = $query->getQuery()->getResult();

        return array_map(static fn (array $row): array => [
            'hunt' => $row[0],
            'riddlesCount' => (int) $row['riddlesCount'],
            'participantsCount' => (int) $row['participantsCount'],
            'record' => null === $row['record'] ? null : (int) $row['record'],
        ], $rows);
    }

    /**
     * How many of the hunts of the member's teams are published, and how many are drafts.
     *
     * @return array{published: int, drafts: int}
     */
    public function countPublishedAndDraftsFor(User $member): array
    {
        /** @var array{published: int|string|null, drafts: int|string|null} $row */
        $row = $this->createQueryBuilder('h')
            ->select('SUM(CASE WHEN h.status = :published THEN 1 ELSE 0 END) AS published')
            ->addSelect('SUM(CASE WHEN h.status = :draft THEN 1 ELSE 0 END) AS drafts')
            ->innerJoin('h.team', 't')
            ->innerJoin('t.members', 'm')
            ->where('m = :member')
            ->setParameter('published', TreasureHuntStatus::Published)
            ->setParameter('draft', TreasureHuntStatus::Draft)
            ->setParameter('member', $member)
            ->getQuery()
            ->getSingleResult();

        return ['published' => (int) $row['published'], 'drafts' => (int) $row['drafts']];
    }
}

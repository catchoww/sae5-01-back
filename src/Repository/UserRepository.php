<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * The accounts that share a team with the member, the member included, oldest first, with the
     * hunts they created and the hunts they played. With a search, only the names that contain it.
     *
     * @return list<array{user: User, huntsCreated: int, huntsPlayed: int}>
     */
    public function findAccountsSharingATeamWith(User $member, string $search = ''): array
    {
        $query = $this->createQueryBuilder('u')
            ->addSelect('(SELECT COUNT(h.id) FROM App\Entity\TreasureHunt h WHERE h.creator = u) AS huntsCreated')
            ->addSelect('(SELECT COUNT(p.id) FROM App\Entity\Participation p WHERE p.participant = u) AS huntsPlayed')
            ->where('EXISTS (SELECT t.id FROM App\Entity\Team t WHERE u MEMBER OF t.members AND :member MEMBER OF t.members)')
            ->setParameter('member', $member)
            ->orderBy('u.createdAt', 'ASC')
            ->addOrderBy('u.id', 'ASC');

        if ('' !== $search) {
            // % and _ typed by the user are letters, not wildcards.
            $query->andWhere("LOWER(CONCAT(u.firstName, ' ', u.lastName)) LIKE :search")
                ->setParameter('search', '%'.addcslashes(mb_strtolower($search), '%_\\').'%');
        }

        /** @var list<array{0: User, huntsCreated: int|string, huntsPlayed: int|string}> $rows */
        $rows = $query->getQuery()->getResult();

        return array_map(static fn (array $row): array => [
            'user' => $row[0],
            'huntsCreated' => (int) $row['huntsCreated'],
            'huntsPlayed' => (int) $row['huntsPlayed'],
        ], $rows);
    }
}

<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\TreasureHunt;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * A hunt belongs to its team: only the team's members see and edit it in the back office.
 * Its riddles and results have no voter of their own, they vote on their hunt.
 *
 * @extends Voter<string, TreasureHunt>
 */
final class TreasureHuntVoter extends Voter
{
    public const string VIEW = 'HUNT_VIEW';
    public const string EDIT = 'HUNT_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::EDIT], true) && $subject instanceof TreasureHunt;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        return $user instanceof User && true === $subject->getTeam()?->isMember($user);
    }
}

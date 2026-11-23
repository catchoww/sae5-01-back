<?php

declare(strict_types=1);

namespace App\Security\Voter;

use App\Entity\Team;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * There is no administrator: the members of a team see its accounts, a leader creates accounts
 * for their teams and renames the members of the teams they lead.
 *
 * @extends Voter<string, User|null>
 */
final class UserVoter extends Voter
{
    public const string LIST = 'USER_LIST';
    public const string CREATE = 'USER_CREATE';
    public const string EDIT = 'USER_EDIT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return match ($attribute) {
            self::LIST, self::CREATE => null === $subject,
            self::EDIT => $subject instanceof User,
            default => false,
        };
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return match ($attribute) {
            self::LIST => !$user->getTeams()->isEmpty(),
            self::CREATE => !$user->getLedTeams()->isEmpty(),
            default => $subject instanceof User && $subject->getTeams()->exists(
                static fn (int $key, Team $team): bool => $team->isLeader($user),
            ),
        };
    }
}

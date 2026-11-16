<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Team;
use App\Entity\User;
use App\Security\Voter\TeamVoter;
use Codeception\Test\Unit;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class TeamVoterTest extends Unit
{
    public function testTheLeaderSeesAndManagesTheTeam(): void
    {
        $leader = $this->user('leader');
        $team = new Team()->setLeader($leader);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($leader, $team, TeamVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($leader, $team, TeamVoter::MANAGE));
    }

    public function testAMemberSeesTheTeamWithoutManagingIt(): void
    {
        $member = $this->user('member');
        $team = new Team()->setLeader($this->user('leader'))->addMember($member);

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($member, $team, TeamVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($member, $team, TeamVoter::MANAGE));
    }

    public function testTheLeaderOfAnotherTeamIsDenied(): void
    {
        $outsider = $this->user('outsider');
        new Team()->setLeader($outsider);
        $team = new Team()->setLeader($this->user('leader'));

        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($outsider, $team, TeamVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($outsider, $team, TeamVoter::MANAGE));
    }

    public function testAFormerLeaderOnlySeesTheTeam(): void
    {
        $former = $this->user('former');
        $team = new Team()->setLeader($former)->setLeader($this->user('leader'));

        $this->assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($former, $team, TeamVoter::VIEW));
        $this->assertSame(VoterInterface::ACCESS_DENIED, $this->vote($former, $team, TeamVoter::MANAGE));
    }

    private function user(string $name): User
    {
        return new User()->setEmail($name.'@example.com');
    }

    private function vote(User $user, Team $team, string $attribute): int
    {
        return new TeamVoter()->vote(new UsernamePasswordToken($user, 'main', $user->getRoles()), $team, [$attribute]);
    }
}

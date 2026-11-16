<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Team;
use App\Entity\TreasureHunt;
use App\Entity\User;
use App\Security\Voter\TreasureHuntVoter;
use Codeception\Test\Unit;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * Who may see and edit a hunt in the back office (#45): the members of its team, nobody else.
 */
final class TreasureHuntVoterTest extends Unit
{
    private const array ATTRIBUTES = [TreasureHuntVoter::VIEW, TreasureHuntVoter::EDIT];

    private TreasureHuntVoter $voter;

    protected function _before(): void
    {
        $this->voter = new TreasureHuntVoter();
    }

    public function testAMemberOfTheHuntsTeamIsGranted(): void
    {
        $member = $this->user('member');
        $team = $this->team($this->user('leader'))->addMember($member);

        $this->assertVotes(VoterInterface::ACCESS_GRANTED, $member, $this->hunt($team));
    }

    public function testTheLeaderOfTheHuntsTeamIsGranted(): void
    {
        $leader = $this->user('leader');

        $this->assertVotes(VoterInterface::ACCESS_GRANTED, $leader, $this->hunt($this->team($leader)));
    }

    public function testAMemberOfAnotherTeamIsDenied(): void
    {
        $outsider = $this->user('outsider');
        $this->team($outsider);

        $this->assertVotes(VoterInterface::ACCESS_DENIED, $outsider, $this->hunt($this->team($this->user('leader'))));
    }

    public function testAUserWithNoTeamIsDenied(): void
    {
        $this->assertVotes(VoterInterface::ACCESS_DENIED, $this->user('player'), $this->hunt($this->team($this->user('leader'))));
    }

    public function testAMemberOfBothTeamsIsGranted(): void
    {
        $both = $this->user('both');
        $this->team($this->user('other leader'))->addMember($both);
        $huntTeam = $this->team($this->user('leader'))->addMember($both);

        $this->assertVotes(VoterInterface::ACCESS_GRANTED, $both, $this->hunt($huntTeam));
    }

    public function testAnAnonymousVisitorIsDenied(): void
    {
        $hunt = $this->hunt($this->team($this->user('leader')));

        foreach (self::ATTRIBUTES as $attribute) {
            $this->assertSame(VoterInterface::ACCESS_DENIED, $this->voter->vote(new NullToken(), $hunt, [$attribute]));
        }
    }

    public function testOtherAttributesAndSubjectsAreLeftToOtherVoters(): void
    {
        $leader = $this->user('leader');
        $token = $this->token($leader);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter->vote($token, $this->hunt($this->team($leader)), ['HUNT_DELETE']));
        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, $this->voter->vote($token, $this->team($leader), [TreasureHuntVoter::VIEW]));
    }

    private function assertVotes(int $expected, User $user, TreasureHunt $hunt): void
    {
        foreach (self::ATTRIBUTES as $attribute) {
            $this->assertSame($expected, $this->voter->vote($this->token($user), $hunt, [$attribute]), $attribute);
        }
    }

    private function user(string $name): User
    {
        return new User()->setEmail(str_replace(' ', '.', $name).'@example.com');
    }

    private function team(User $leader): Team
    {
        return new Team()->setLeader($leader);
    }

    private function hunt(Team $team): TreasureHunt
    {
        return new TreasureHunt()->setTeam($team);
    }

    private function token(User $user): TokenInterface
    {
        return new UsernamePasswordToken($user, 'main', $user->getRoles());
    }
}

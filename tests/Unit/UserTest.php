<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\Team;
use App\Entity\User;
use Codeception\Test\Unit;

final class UserTest extends Unit
{
    public function testCreatorRoleComesFromTeamMembership(): void
    {
        $user = new User();
        $this->assertSame(['ROLE_USER'], $user->getRoles());

        new Team()->setLeader($user);
        $this->assertSame(['ROLE_USER', 'ROLE_CREATOR'], $user->getRoles());
    }

    public function testCreatorRoleIsNeverStored(): void
    {
        $user = new User()->setRoles(['ROLE_CREATOR']);

        $this->assertSame(['ROLE_USER'], $user->getRoles());
    }
}

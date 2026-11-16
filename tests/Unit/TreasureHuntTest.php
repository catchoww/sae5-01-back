<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Entity\FreeTextRiddle;
use App\Entity\Participation;
use App\Entity\TreasureHunt;
use App\Enum\TreasureHuntStatus;
use Codeception\Test\Unit;

final class TreasureHuntTest extends Unit
{
    public function testADraftWithoutRiddleCannotBePublished(): void
    {
        $hunt = $this->hunt(TreasureHuntStatus::Draft);

        $this->assertFalse($hunt->canBePublished());
        $this->expectException(\LogicException::class);
        $hunt->publish(new \DateTimeImmutable());
    }

    public function testPublishingADraftSetsItsDate(): void
    {
        $hunt = $this->hunt(TreasureHuntStatus::Draft)->addRiddle(new FreeTextRiddle());
        $now = new \DateTimeImmutable('2026-11-16 10:00');

        $hunt->publish($now);

        $this->assertSame(TreasureHuntStatus::Published, $hunt->getStatus());
        $this->assertSame($now, $hunt->getPublishedAt());
    }

    public function testOnlyAPublishedHuntCanBeArchived(): void
    {
        $this->assertFalse($this->hunt(TreasureHuntStatus::Draft)->canBeArchived());

        $hunt = $this->hunt(TreasureHuntStatus::Published);
        $hunt->archive();

        $this->assertSame(TreasureHuntStatus::Archived, $hunt->getStatus());
    }

    public function testAJoinedHuntCannotBeDeleted(): void
    {
        $hunt = $this->hunt(TreasureHuntStatus::Published);
        $this->assertTrue($hunt->canBeDeleted());

        $hunt->addParticipation(new Participation());

        $this->assertFalse($hunt->canBeDeleted());
    }

    private function hunt(TreasureHuntStatus $status): TreasureHunt
    {
        return new TreasureHunt()->setStatus($status);
    }
}

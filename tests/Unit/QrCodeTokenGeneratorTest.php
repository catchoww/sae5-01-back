<?php

declare(strict_types=1);

namespace App\Tests\Unit;

use App\Service\QrCodeTokenGenerator;
use App\Tests\Support\UnitTester;
use Codeception\Test\Unit;

/**
 * The token a QR code riddle expects (#55).
 */
final class QrCodeTokenGeneratorTest extends Unit
{
    protected UnitTester $tester;

    public function testATokenHasTwentyReadableCharacters(): void
    {
        $token = new QrCodeTokenGenerator()->generate();

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{20}$/', $token);
    }

    public function testTwoTokensDiffer(): void
    {
        $generator = new QrCodeTokenGenerator();

        $this->assertNotSame($generator->generate(), $generator->generate());
    }
}

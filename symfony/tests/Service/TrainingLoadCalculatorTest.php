<?php

namespace App\Tests\Service;

use App\Service\TrainingLoadCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TrainingLoadCalculatorTest extends TestCase
{
    public function testItCalculatesRunningAndStrengthLoad(): void
    {
        $calculator = new TrainingLoadCalculator();

        self::assertSame(110.0, $calculator->running(10, 500, 4500));
        self::assertSame(91.0, $calculator->strength(7000, 18, 3600));
    }

    public function testItCalculatesAcuteChronicRatio(): void
    {
        self::assertSame(1.25, (new TrainingLoadCalculator())->ratio(250, 800));
        self::assertNull((new TrainingLoadCalculator())->ratio(0, 0));
    }

    #[DataProvider('zoneProvider')]
    public function testItClassifiesRatio(?float $ratio, string $expected): void
    {
        self::assertSame($expected, (new TrainingLoadCalculator())->zone($ratio)['key']);
    }

    public static function zoneProvider(): iterable
    {
        yield [null, 'unknown'];
        yield [.7, 'low'];
        yield [1.0, 'balanced'];
        yield [1.4, 'elevated'];
        yield [1.6, 'high'];
    }
}

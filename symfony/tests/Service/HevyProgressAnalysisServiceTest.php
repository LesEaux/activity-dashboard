<?php

namespace App\Tests\Service;

use App\Service\HevyProgressAnalysisService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class HevyProgressAnalysisServiceTest extends TestCase
{
    #[DataProvider('statusProvider')]
    public function testItDetectsExpectedStatus(array $values, string $expectedStatus): void
    {
        $now = new \DateTimeImmutable('2026-08-25 12:00:00');
        $appearances = [];
        foreach ($values as $index => $value) {
            $date = $now->modify(sprintf('-%d days', (count($values) - 1 - $index) * 3));
            $appearances[] = [
                'date_iso' => $date->format('Y-m-d'),
                'timestamp' => $date->getTimestamp(),
                'max_weight' => $value,
                'total_reps' => 10,
            ];
        }

        $analysis = (new HevyProgressAnalysisService())->analyze($appearances, $now);

        self::assertSame($expectedStatus, $analysis['status']);
    }

    public static function statusProvider(): iterable
    {
        yield 'progression' => [[60, 62.5, 65, 67.5], 'progression'];
        yield 'stagnation' => [[60, 60, 60, 60, 60], 'stagnation'];
        yield 'regression' => [[80, 80, 70, 70], 'regression'];
        yield 'stable' => [[80, 81, 80, 81], 'stable'];
    }

    public function testItDetectsAbsenceAndFrequency(): void
    {
        $now = new \DateTimeImmutable('2026-08-25 12:00:00');
        $appearances = [
            ['date_iso' => '2026-07-20', 'timestamp' => (new \DateTimeImmutable('2026-07-20'))->getTimestamp(), 'max_weight' => 60, 'total_reps' => 10],
            ['date_iso' => '2026-08-01', 'timestamp' => (new \DateTimeImmutable('2026-08-01'))->getTimestamp(), 'max_weight' => 62.5, 'total_reps' => 10],
        ];

        $analysis = (new HevyProgressAnalysisService())->analyze($appearances, $now);

        self::assertSame('absent', $analysis['status']);
        self::assertSame(24, $analysis['days_since_last']);
        self::assertSame(0.3, $analysis['weekly_frequency']);
    }
}

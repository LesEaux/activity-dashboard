<?php

namespace App\Tests\Service;

use App\Entity\Activity;
use App\Entity\PlannedTrainingSession;
use App\Service\PlannedSessionMatcher;
use PHPUnit\Framework\TestCase;

final class PlannedSessionMatcherTest extends TestCase
{
    public function testItMatchesACompletedRun(): void
    {
        $planned = $this->runningSession('2026-08-20');
        $activity = (new Activity())
            ->setStravaId('1')->setName('Trail réalisé')->setSportType('TrailRun')
            ->setStartDate(new \DateTimeImmutable('2026-08-20 07:35'))->setDistance(20000)
            ->setElevation(800)->setMovingTime(7200)->setRawData([]);

        $result = (new PlannedSessionMatcher())->match($planned, [$activity], [], new \DateTimeImmutable('2026-08-27'));

        self::assertSame('completed', $result['status']);
        self::assertSame(100, $result['score']);
        self::assertSame('Strava', $result['actual']['source']);
    }

    public function testItMarksAnUnmatchedPastSessionAsMissed(): void
    {
        $result = (new PlannedSessionMatcher())->match($this->runningSession('2026-08-20'), [], [], new \DateTimeImmutable('2026-08-27'));
        self::assertSame('missed', $result['status']);
    }

    public function testItKeepsAnUnmatchedFutureSessionUpcoming(): void
    {
        $result = (new PlannedSessionMatcher())->match($this->runningSession('2026-09-20'), [], [], new \DateTimeImmutable('2026-08-27'));
        self::assertSame('future', $result['status']);
    }

    public function testItKeepsAnUnmatchedSessionTodayUpcoming(): void
    {
        $result = (new PlannedSessionMatcher())->match($this->runningSession('2026-08-27'), [], [], new \DateTimeImmutable('2026-08-27 18:00'));
        self::assertSame('future', $result['status']);
    }

    public function testItKeepsALockedManualStatus(): void
    {
        $planned = $this->runningSession('2026-08-20')->setMatchLocked(true)->setManualStatus('partial');
        $result = (new PlannedSessionMatcher())->match($planned, [], [], new \DateTimeImmutable('2026-08-27'));
        self::assertSame('partial', $result['status']);
        self::assertTrue($result['locked']);
    }

    public function testItMarksACancelledSession(): void
    {
        $result = (new PlannedSessionMatcher())->match($this->runningSession('2026-08-20')->setCancelled(true), [], []);
        self::assertSame('cancelled', $result['status']);
    }

    private function runningSession(string $date): PlannedTrainingSession
    {
        return (new PlannedTrainingSession('planned-'.$date))
            ->setScheduledDate(new \DateTimeImmutable($date))->setSport('trail')->setSessionType('long_run')
            ->setTitle('Sortie longue')->setPlannedDistanceKm(20)->setPlannedElevationM(800)->setPlannedDurationMinutes(120);
    }
}

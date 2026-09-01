<?php

namespace App\Tests\Service;

use App\Entity\PlannedTrainingSession;
use App\Repository\PlannedTrainingSessionRepository;
use App\Service\TrainingPlanImportService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class TrainingPlanImportServiceTest extends TestCase
{
    public function testItImportsAValidSession(): void
    {
        $repository = $this->createMock(PlannedTrainingSessionRepository::class);
        $repository->method('findOneBy')->willReturn(null);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::isInstanceOf(PlannedTrainingSession::class));
        $entityManager->expects(self::once())->method('flush');

        $result = (new TrainingPlanImportService($repository, $entityManager))->import(json_encode([
            'schema_version' => '1.0',
            'sessions' => [[
                'external_id' => 'trail-2026-09-01', 'date' => '2026-09-01', 'start_time' => '07:30',
                'sport' => 'trail', 'session_type' => 'endurance', 'title' => 'Trail facile',
                'planned_duration_minutes' => 60, 'intensity' => ['rpe' => 4], 'exercises' => [],
            ]],
        ], JSON_THROW_ON_ERROR));

        self::assertSame(['created' => 1, 'updated' => 0, 'total' => 1], $result);
    }

    public function testItRejectsInvalidRpe(): void
    {
        $service = new TrainingPlanImportService($this->createStub(PlannedTrainingSessionRepository::class), $this->createStub(EntityManagerInterface::class));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('RPE doit être compris entre 1 et 10');
        $service->import('{"schema_version":"1.0","sessions":[{"external_id":"x","date":"2026-09-01","sport":"trail","session_type":"endurance","title":"Test","intensity":{"rpe":11}}]}');
    }

    public function testItRejectsDuplicateExternalIds(): void
    {
        $service = new TrainingPlanImportService($this->createStub(PlannedTrainingSessionRepository::class), $this->createStub(EntityManagerInterface::class));
        $session = ['external_id' => 'same', 'date' => '2026-09-01', 'sport' => 'rest', 'session_type' => 'rest', 'title' => 'Repos'];

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('external_id dupliqué');
        $service->import(json_encode(['schema_version' => '1.0', 'sessions' => [$session, $session]], JSON_THROW_ON_ERROR));
    }
}

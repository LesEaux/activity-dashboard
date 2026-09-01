<?php

namespace App\Controller;

use App\Service\HevyImportService;
use App\Service\HevyExerciseCatalogImportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HevyController extends AbstractController
{
    #[Route('/hevy/refresh', name: 'app_hevy_refresh', methods: ['POST'])]
    public function refresh(
        HevyImportService $hevyImportService,
        HevyExerciseCatalogImportService $catalogImportService,
    ): RedirectResponse
    {
        $result = $hevyImportService->importLatestWorkouts(10);
        $templateCount = $catalogImportService->import();

        $this->addFlash(
            'success',
            sprintf(
                'Hevy actualisé : %d séance(s) créée(s), %d mise(s) à jour, %d exercices synchronisés.',
                $result['created'],
                $result['updated'],
                $templateCount,
            )
        );

        return $this->redirectToRoute('app_hevy_dashboard');
    }
}

<?php

namespace App\Controller;

use App\Service\TrainingSummaryBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(TrainingSummaryBuilder $trainingSummaryBuilder): Response
    {
        return $this->render('dashboard/index.html.twig', [
            'summary' => $trainingSummaryBuilder->build(),
        ]);
    }

    #[Route('/dashboard/refresh', name: 'app_dashboard_refresh', methods: ['POST'])]
    public function refresh(): RedirectResponse
    {
        $projectDir = $this->getParameter('kernel.project_dir');

        $importProcess = new Process(['php', 'bin/console', 'app:strava:import'], $projectDir);
        $importProcess->setTimeout(120);
        $importProcess->mustRun();

        $summaryProcess = new Process(['php', 'bin/console', 'app:strava:weekly-summary'], $projectDir);
        $summaryProcess->setTimeout(120);
        $summaryProcess->mustRun();

        $this->addFlash('success', 'Données Strava actualisées.');

        return $this->redirectToRoute('app_dashboard');
    }
}

<?php

namespace App\Controller;

use App\Service\TrainingSummaryBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AnalyticsController extends AbstractController
{
    #[Route('/analytics', name: 'app_analytics')]
    public function index(TrainingSummaryBuilder $trainingSummaryBuilder): Response
    {
        return $this->render('analytics/index.html.twig', [
            'summary' => $trainingSummaryBuilder->build(),
        ]);
    }
}

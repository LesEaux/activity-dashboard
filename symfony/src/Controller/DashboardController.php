<?php

namespace App\Controller;

use App\Service\TrainingSummaryBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(TrainingSummaryBuilder $trainingSummaryBuilder): Response
    {
        return $this->render('dashboard/index.html.twig', [
            'summary' => $trainingSummaryBuilder->build(),
        ]);
    }
}

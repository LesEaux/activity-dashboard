<?php

namespace App\Controller;

use App\Service\CrossTrainingAnalysisBuilder;
use App\Service\DailyCoachBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrainingLoadController extends AbstractController
{
    #[Route('/training-load', name: 'app_training_load')]
    public function index(CrossTrainingAnalysisBuilder $builder, DailyCoachBuilder $dailyCoachBuilder): Response
    {
        $analysis = $builder->build();
        return $this->render('training_load/index.html.twig', ['analysis' => $analysis, 'daily_coach' => $dailyCoachBuilder->build($analysis)]);
    }
}

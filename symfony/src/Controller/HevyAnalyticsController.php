<?php

namespace App\Controller;

use App\Service\HevyExerciseProgressionBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HevyAnalyticsController extends AbstractController
{
    #[Route('/hevy/analytics', name: 'app_hevy_analytics')]
    public function index(Request $request, HevyExerciseProgressionBuilder $builder): Response
    {
        return $this->render('hevy_analytics/index.html.twig', [
            'progression' => $builder->build($request->query->getString('exercise') ?: null),
        ]);
    }
}

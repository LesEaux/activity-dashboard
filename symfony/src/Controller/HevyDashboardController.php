<?php

namespace App\Controller;

use App\Service\HevyDashboardBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HevyDashboardController extends AbstractController
{
    #[Route('/hevy', name: 'app_hevy_dashboard')]
    public function index(
        HevyDashboardBuilder $hevyDashboardBuilder,
    ): Response {
        return $this->render('hevy_dashboard/index.html.twig', [
            'dashboard' => $hevyDashboardBuilder->build(),
        ]);
    }
}

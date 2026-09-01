<?php

namespace App\Controller;

use App\Service\TrainingAdherenceBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrainingAdherenceController extends AbstractController
{
    #[Route('/calendar/adherence', name: 'app_training_adherence')]
    public function index(TrainingAdherenceBuilder $builder): Response
    {
        return $this->render('training_calendar/adherence.html.twig', ['adherence' => $builder->build()]);
    }
}

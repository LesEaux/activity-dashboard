<?php

namespace App\Controller;

use App\Service\TrainingCalendarBuilder;
use App\Service\TrainingPlanImportService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrainingCalendarController extends AbstractController
{
    #[Route('/calendar', name: 'app_training_calendar', methods: ['GET'])]
    public function index(Request $request, TrainingCalendarBuilder $builder): Response
    {
        return $this->render('training_calendar/index.html.twig', [
            'calendar' => $builder->build($request->query->getString('month') ?: null),
        ]);
    }

    #[Route('/calendar/import', name: 'app_training_calendar_import', methods: ['POST'])]
    public function import(Request $request, TrainingPlanImportService $importService): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('training_plan_import', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Le formulaire d’import a expiré.');
            return $this->redirectToRoute('app_training_calendar');
        }

        $file = $request->files->get('training_plan');
        if (!$file instanceof UploadedFile || !$file->isValid()) {
            $this->addFlash('error', 'Sélectionne un fichier JSON valide.');
            return $this->redirectToRoute('app_training_calendar');
        }
        if ($file->getSize() > 2_000_000 || strtolower($file->getClientOriginalExtension()) !== 'json') {
            $this->addFlash('error', 'Le fichier doit être un JSON de moins de 2 Mo.');
            return $this->redirectToRoute('app_training_calendar');
        }

        try {
            $result = $importService->import($file->getContent());
            $this->addFlash('success', sprintf('%d séances importées : %d créées, %d mises à jour.', $result['total'], $result['created'], $result['updated']));
        } catch (\InvalidArgumentException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('app_training_calendar');
    }
}

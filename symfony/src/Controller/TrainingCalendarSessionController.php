<?php

namespace App\Controller;

use App\Entity\PlannedTrainingSession;
use App\Service\PlannedTrainingSessionEditor;
use App\Service\TrainingSessionMatchCandidateBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TrainingCalendarSessionController extends AbstractController
{
    #[Route('/calendar/session/new', name: 'app_training_calendar_session_new', methods: ['GET', 'POST'])]
    public function new(Request $request, PlannedTrainingSessionEditor $editor, EntityManagerInterface $entityManager): Response
    {
        $session = new PlannedTrainingSession('manual-'.date('YmdHis').'-'.bin2hex(random_bytes(4)));
        $session->setScheduledDate(new \DateTimeImmutable($request->query->getString('date') ?: 'today'))
            ->setSport('trail')->setSessionType('endurance')->setTitle('Nouvelle séance');

        if ($request->isMethod('POST') && $this->save($request, $session, $editor, $entityManager)) {
            $this->addFlash('success', 'Séance créée.');
            return $this->calendarRedirect($session);
        }

        return $this->render('training_calendar/session_form.html.twig', ['session' => $session, 'candidates' => [], 'is_new' => true]);
    }

    #[Route('/calendar/session/{id}/edit', name: 'app_training_calendar_session_edit', methods: ['GET', 'POST'])]
    public function edit(PlannedTrainingSession $session, Request $request, PlannedTrainingSessionEditor $editor, TrainingSessionMatchCandidateBuilder $candidateBuilder, EntityManagerInterface $entityManager): Response
    {
        if ($request->isMethod('POST') && $this->save($request, $session, $editor, $entityManager)) {
            $this->addFlash('success', 'Séance mise à jour.');
            return $this->calendarRedirect($session);
        }

        return $this->render('training_calendar/session_form.html.twig', ['session' => $session, 'candidates' => $candidateBuilder->build($session), 'is_new' => false]);
    }

    #[Route('/calendar/session/{id}/move', name: 'app_training_calendar_session_move', methods: ['POST'])]
    public function move(PlannedTrainingSession $session, Request $request, PlannedTrainingSessionEditor $editor, EntityManagerInterface $entityManager): JsonResponse
    {
        try {
            $data = $request->toArray();
            if (!$this->isCsrfTokenValid('calendar_session_move', (string) ($data['_token'] ?? ''))) return $this->json(['error' => 'Jeton expiré.'], 403);
            $editor->move($session, (string) ($data['date'] ?? ''), isset($data['time']) ? (string) $data['time'] : null);
            $entityManager->flush();
            return $this->json(['ok' => true]);
        } catch (\Throwable $exception) {
            return $this->json(['error' => $exception->getMessage()], 422);
        }
    }

    #[Route('/calendar/session/{id}/delete', name: 'app_training_calendar_session_delete', methods: ['POST'])]
    public function delete(PlannedTrainingSession $session, Request $request, EntityManagerInterface $entityManager): RedirectResponse
    {
        $month = $session->getScheduledDate()->format('Y-m');
        if ($this->isCsrfTokenValid('calendar_session_delete', $request->request->getString('_token'))) {
            $entityManager->remove($session); $entityManager->flush(); $this->addFlash('success', 'Séance supprimée.');
        } else $this->addFlash('error', 'Le formulaire de suppression a expiré.');
        return $this->redirectToRoute('app_training_calendar', ['month' => $month]);
    }

    private function save(Request $request, PlannedTrainingSession $session, PlannedTrainingSessionEditor $editor, EntityManagerInterface $entityManager): bool
    {
        if (!$this->isCsrfTokenValid('calendar_session_edit', $request->request->getString('_token'))) { $this->addFlash('error', 'Le formulaire a expiré.'); return false; }
        try { $editor->apply($session, $request->request->all()); $entityManager->persist($session); $entityManager->flush(); return true; }
        catch (\InvalidArgumentException $exception) { $this->addFlash('error', $exception->getMessage()); return false; }
    }

    private function calendarRedirect(PlannedTrainingSession $session): RedirectResponse
    {
        return $this->redirectToRoute('app_training_calendar', ['month' => $session->getScheduledDate()->format('Y-m')]);
    }
}

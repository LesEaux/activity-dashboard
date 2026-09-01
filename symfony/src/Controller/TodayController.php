<?php

namespace App\Controller;

use App\Entity\PlannedTrainingSession;
use App\Service\TodayPageBuilder;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class TodayController extends AbstractController
{
    #[Route('/today', name: 'app_today', methods: ['GET'])]
    public function index(TodayPageBuilder $builder): Response
    {
        return $this->render('today/index.html.twig', ['today' => $builder->build()]);
    }

    #[Route('/today/session/{id}/complete', name: 'app_today_session_complete', methods: ['POST'])]
    public function complete(PlannedTrainingSession $session, Request $request, EntityManagerInterface $entityManager): RedirectResponse
    {
        if (!$this->validToken($session, $request)) return $this->expiredForm();
        $session->setCancelled(false)->setManualStatus('completed')->setMatchLocked(true);
        $entityManager->flush();
        $this->addFlash('success', 'Séance marquée comme terminée.');
        return $this->redirectToRoute('app_today');
    }

    #[Route('/today/session/{id}/postpone', name: 'app_today_session_postpone', methods: ['POST'])]
    public function postpone(PlannedTrainingSession $session, Request $request, EntityManagerInterface $entityManager): RedirectResponse
    {
        if (!$this->validToken($session, $request)) return $this->expiredForm();
        $session->setScheduledDate($session->getScheduledDate()->modify('+1 day'))->setCancelled(false)
            ->setManualStatus(null)->setMatchLocked(false)->setMatchedSource(null)->setMatchedExternalId(null);
        $entityManager->flush();
        $this->addFlash('success', 'Séance reportée à demain.');
        return $this->redirectToRoute('app_today');
    }

    #[Route('/today/session/{id}/cancel', name: 'app_today_session_cancel', methods: ['POST'])]
    public function cancel(PlannedTrainingSession $session, Request $request, EntityManagerInterface $entityManager): RedirectResponse
    {
        if (!$this->validToken($session, $request)) return $this->expiredForm();
        $session->setCancelled(true)->setManualStatus('cancelled')->setMatchLocked(true);
        $entityManager->flush();
        $this->addFlash('success', 'Séance annulée.');
        return $this->redirectToRoute('app_today');
    }

    private function validToken(PlannedTrainingSession $session, Request $request): bool
    {
        return $this->isCsrfTokenValid('today_session_'.$session->getId(), $request->request->getString('_token'));
    }

    private function expiredForm(): RedirectResponse
    {
        $this->addFlash('error', 'Le formulaire a expiré. Réessaie.');
        return $this->redirectToRoute('app_today');
    }
}

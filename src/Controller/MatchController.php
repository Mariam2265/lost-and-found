<?php

namespace App\Controller;

use App\Entity\ItemMatch;
use App\Repository\ItemMatchRepository;
use App\Service\MatchingService;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/match')]
class MatchController extends AbstractController
{
    #[Route('', name: 'app_match_index', methods: ['GET'])]
    public function index(ItemMatchRepository $repo): Response
    {
        return $this->render('match/index.html.twig', ['matches' => $repo->findActive()]);
    }

    #[Route('/scan', name: 'app_match_scan', methods: ['POST'])]
    public function scan(Request $request, MatchingService $matcher): Response
    {
        if ($this->isCsrfTokenValid('scan_matches', (string) $request->request->get('_token'))) {
            $count = $matcher->scanAll();
            $this->addFlash('success', sprintf('Scan finished: %d new match(es) found.', $count));
        }

        return $this->redirectToRoute('app_match_index');
    }

    #[Route('/{id}/{decision}', name: 'app_match_decide', requirements: ['id' => '\d+', 'decision' => 'confirm|dismiss'], methods: ['POST'])]
    public function decide(ItemMatch $match, string $decision, Request $request, EntityManagerInterface $em, NotificationService $notifier): Response
    {
        if (!$this->isCsrfTokenValid('match' . $match->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($decision === 'confirm') {
            $match->setStatus(ItemMatch::STATUS_CONFIRMED);
            $lost = $match->getLostItem();
            $found = $match->getFoundItem();

            $notifier->notify(
                $lost->getOwner(),
                sprintf('The admin confirmed a match for your lost item "%s". Open it and send a request.', $lost->getTitle()),
                'app_my_report_matches',
                ['id' => $lost->getId()],
                'match'
            );
            $notifier->notify(
                $found->getOwner(),
                sprintf('The admin confirmed that the owner of "%s" may have been found.', $found->getTitle()),
                'app_my_report_matches',
                ['id' => $found->getId()],
                'match'
            );
            $this->addFlash('success', 'Match confirmed. Both members were notified.');
        } else {
            $match->setStatus(ItemMatch::STATUS_DISMISSED);
            $this->addFlash('warning', 'Match dismissed.');
        }
        $em->flush();

        return $this->redirectToRoute('app_match_index');
    }

    #[Route('/{id}/delete', name: 'app_match_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(ItemMatch $match, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete_match' . $match->getId(), (string) $request->request->get('_token'))) {
            $em->remove($match);
            $em->flush();
            $this->addFlash('success', 'Match deleted.');
        }

        return $this->redirectToRoute('app_match_index');
    }
}
<?php

namespace App\Controller;

use App\Entity\Claim;
use App\Entity\Item;
use App\Repository\ClaimRepository;
use App\Repository\ItemMatchRepository;
use App\Repository\ItemRepository;
use App\Service\MatchingService;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/admin', name: 'app_admin')]
    public function dashboard(ItemRepository $items, ClaimRepository $claims, ItemMatchRepository $matches): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'publishedCount' => $items->count(['reviewStatus' => 'approved']),
            'lostCount' => $items->count(['status' => 'lost', 'resolved' => false, 'reviewStatus' => 'approved']),
            'foundCount' => $items->count(['status' => 'found', 'resolved' => false, 'reviewStatus' => 'approved']),
            'resolvedCount' => $items->count(['resolved' => true, 'reviewStatus' => 'approved']),
            'matchCount' => count($matches->findActive()),
            'pendingItems' => $items->findBy(['reviewStatus' => 'pending'], ['createdAt' => 'DESC']),
            'pendingClaims' => $claims->findBy(['status' => 'pending'], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/admin/item/{id}/review/{decision}', name: 'app_admin_item_review', requirements: ['id' => '\d+', 'decision' => 'approve|reject'], methods: ['POST'])]
    public function review(
        Item $item,
        string $decision,
        Request $request,
        EntityManagerInterface $em,
        MatchingService $matcher,
        NotificationService $notifier,
    ): Response {
        if (!$this->isCsrfTokenValid('review' . $item->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($decision === 'approve') {
            $item->setReviewStatus(Item::REVIEW_APPROVED);
            $notifier->notify(
                $item->getOwner(),
                sprintf('Your report "%s" was approved and is now published.', $item->getTitle()),
                'app_item_view',
                ['id' => $item->getId()],
                'success'
            );

            // Smart Match: look for lost/found pairs.
            $newMatches = $matcher->matchFor($item);
            $em->flush();

            $this->addFlash('success', $newMatches > 0
                ? sprintf('Report approved. %d possible match(es) found!', $newMatches)
                : 'Report approved and published.');
        } else {
            $item->setReviewStatus(Item::REVIEW_REJECTED);
            $notifier->notify(
                $item->getOwner(),
                sprintf('Your report "%s" was rejected. You can edit it and send it again.', $item->getTitle()),
                'app_my_reports',
                [],
                'warning'
            );
            $em->flush();
            $this->addFlash('warning', 'Report rejected. It stays hidden from the public.');
        }

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/admin/claim/{id}/{decision}', name: 'app_admin_claim_decide', requirements: ['id' => '\d+', 'decision' => 'approve|reject'], methods: ['POST'])]
    public function decide(Claim $claim, string $decision, Request $request, EntityManagerInterface $em, NotificationService $notifier): Response
    {
        if (!$this->isCsrfTokenValid('decide' . $claim->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $item = $claim->getItem();
        if ($claim->getStatus() !== Claim::STATUS_PENDING || ($decision === 'approve' && $item->isResolved())) {
            $this->addFlash('warning', 'This claim can no longer be decided.');

            return $this->redirectToRoute('app_claim_index');
        }

        if ($decision === 'approve') {
            $claim->setStatus(Claim::STATUS_APPROVED);
            $item->setResolved(true);
            $notifier->notify(
                $item->getOwner(),
                sprintf('Good news! Your report "%s" was marked as returned.', $item->getTitle()),
                'app_my_reports',
                [],
                'success'
            );
            $notifier->notify($claim->getClaimant(), sprintf('Your claim for "%s" was approved. The admin will contact you.', $item->getTitle()), 'app_my_claims', [], 'success');

            // The item is returned: the other waiting claims are closed.
            foreach ($item->getClaims() as $other) {
                if ($other !== $claim && $other->getStatus() === Claim::STATUS_PENDING) {
                    $other->setStatus(Claim::STATUS_REJECTED);
                    $notifier->notify($other->getClaimant(), sprintf('Your claim for "%s" was rejected.', $item->getTitle()), 'app_my_claims', [], 'warning');
                }
            }
            $this->addFlash('success', 'Claim approved. The item is now marked as resolved.');
        } else {
            $claim->setStatus(Claim::STATUS_REJECTED);
            $notifier->notify($claim->getClaimant(), sprintf('Your claim for "%s" was rejected.', $item->getTitle()), 'app_my_claims', [], 'warning');
            $this->addFlash('warning', 'Claim rejected.');
        }
        $em->flush();

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/admin/item/{id}/resolve', name: 'app_admin_item_resolve', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleResolved(Item $item, Request $request, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('resolve' . $item->getId(), (string) $request->request->get('_token'))) {
            $item->setResolved(!$item->isResolved());
            $em->flush();
            $this->addFlash('success', 'Item status updated.');
        }

        return $this->redirectToRoute('app_item_index');
    }
}
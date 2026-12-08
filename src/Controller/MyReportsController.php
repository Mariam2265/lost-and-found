<?php

namespace App\Controller;

use App\Service\QrCodeService;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Entity\Item;
use App\Form\ItemType;
use App\Repository\ItemMatchRepository;
use App\Repository\ItemRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/my-reports')]
class MyReportsController extends AbstractController
{
    #[Route('', name: 'app_my_reports', methods: ['GET'])]
    public function index(ItemRepository $items, ItemMatchRepository $matches): Response
    {
        $groups = ['pending' => [], 'approved' => [], 'rejected' => []];
        $matchCounts = [];

        foreach ($items->findBy(['owner' => $this->getUser()], ['createdAt' => 'DESC']) as $item) {
            $groups[$item->getReviewStatus()][] = $item;

            // Number of possible matches for each published item that is not returned yet.
            if ($item->isApproved() && !$item->isResolved()) {
                $matchCounts[$item->getId()] = count($matches->findActiveForItem($item));
            }
        }

        return $this->render('my_reports/index.html.twig', [
            'groups' => $groups,
            'matchCounts' => $matchCounts,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_my_report_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Item $item, Request $request, EntityManagerInterface $em, FileUploader $uploader): Response
    {
        $this->checkOwner($item);

        if ($item->isResolved()) {
            $this->addFlash('warning', 'This item was already returned. It cannot be edited.');

            return $this->redirectToRoute('app_my_reports');
        }

        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $file = $form->get('photoFile')->getData();
            if ($file) {
                $item->setPhoto($uploader->upload($file));
            }

            // Remove this line if edited posts should stay published without a new check.
            $item->setReviewStatus(Item::REVIEW_PENDING);

            $em->flush();

            $this->addFlash('success', 'Your changes were saved. The report is back in the waiting list until the admin approves it.');

            return $this->redirectToRoute('app_my_reports');
        }

        return $this->render('my_reports/edit.html.twig', [
            'item' => $item,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_my_report_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Item $item, Request $request, EntityManagerInterface $em): Response
    {
        $this->checkOwner($item);

        if ($this->isCsrfTokenValid('delete_mine' . $item->getId(), (string) $request->request->get('_token'))) {
            $em->remove($item);
            $em->flush();
            $this->addFlash('success', 'Your report was deleted.');
        }

        return $this->redirectToRoute('app_my_reports');
    }

    #[Route('/{id}/matches', name: 'app_my_report_matches', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function matches(Item $item, ItemMatchRepository $matches): Response
    {
        $this->checkOwner($item);

        return $this->render('my_reports/matches.html.twig', [
            'item' => $item,
            'matches' => $matches->findActiveForItem($item),
        ]);
    }

    #[Route('/{id}/poster', name: 'app_my_report_poster', requirements: ['id' => '\d+'], methods: ['GET'])]
public function poster(Item $item, QrCodeService $qr): Response
{
    $this->checkOwner($item);

    // The QR code must open a page that the other members can see.
    if (!$item->isApproved() || $item->isResolved()) {
        $this->addFlash('warning', 'A poster is available only for published items that are not returned yet.');

        return $this->redirectToRoute('app_my_reports');
    }

    $viewUrl = $this->generateUrl('app_item_view', ['id' => $item->getId()], UrlGeneratorInterface::ABSOLUTE_URL);
    $claimUrl = $this->generateUrl('app_item_claim', ['id' => $item->getId()], UrlGeneratorInterface::ABSOLUTE_URL);

    return $this->render('my_reports/poster.html.twig', [
        'item' => $item,
        'viewUrl' => $viewUrl,
        'claimUrl' => $claimUrl,
        'claimQr' => $qr->dataUri($claimUrl),
    ]);
}

    private function checkOwner(Item $item): void
    {
        if ($item->getOwner() !== $this->getUser()) {
            throw $this->createAccessDeniedException('This is not your report.');
        }
    }
}
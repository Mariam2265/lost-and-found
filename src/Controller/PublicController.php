<?php

namespace App\Controller;
use App\Repository\ClaimRepository;
use App\Entity\Claim;
use App\Entity\Item;
use App\Repository\LocationRepository;
use App\Service\QrCodeService;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use App\Entity\User;
use App\Form\ItemType;
use App\Form\PublicClaimType;
use App\Repository\CategoryRepository;
use App\Repository\ItemRepository;
use App\Service\FileUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PublicController extends AbstractController
{
    #[Route('/items', name: 'app_items', methods: ['GET'])]
    public function browse(Request $request, ItemRepository $items, CategoryRepository $categories, LocationRepository $locations): Response
    {
        $q = trim((string) $request->query->get('q', ''));
        $status = $request->query->get('status');
        $status = in_array($status, ['lost', 'found'], true) ? $status : null;
        $categoryId = $request->query->getInt('category') ?: null;

        $locationId = $request->query->getInt('location') ?: null;

        $all = $items->search($q ?: null, $status, $categoryId, false, true, $locationId);

        $perPage = 9;
        $total = count($all);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $request->query->getInt('page', 1)), $pages);

        return $this->render('public/browse.html.twig', [
            'items' => array_slice($all, ($page - 1) * $perPage, $perPage),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'categories' => $categories->findAll(),
            'q' => $q,
            'status' => $status,
            'categoryId' => $categoryId,
            'locations' => $locations->findAll(),
            'locationId' => $locationId,
        ]);
    }

    #[Route('/items/{id}', name: 'app_item_view', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function view(Item $item, QrCodeService $qr): Response
    {
        $isOwner = $item->getOwner() === $this->getUser();

        // Unpublished reports are visible only to the admin and to their owner.
        if (!$item->isApproved() && !$this->isGranted('ROLE_ADMIN') && !$isOwner) {
            throw $this->createNotFoundException();
        }

        // Same QR code as on the poster: it opens the claim page.
        $claimQr = $item->isApproved() && !$item->isResolved()
            ? $qr->dataUri($this->generateUrl('app_item_claim', ['id' => $item->getId()], UrlGeneratorInterface::ABSOLUTE_URL))
            : null;

        return $this->render('public/view.html.twig', [
            'item' => $item,
            'isOwner' => $isOwner,
            'claimQr' => $claimQr,
        ]);
    }

    #[Route('/report', name: 'app_report', methods: ['GET', 'POST'])]
    public function report(Request $request, EntityManagerInterface $em, FileUploader $uploader, RateLimiterFactory $reportLimiter): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        $item = new Item();
        $item->setOwner($user);
        $item->setContactName((string) $user->getFullName());
        $item->setContactEmail($user->getUserIdentifier());

        $type = $request->query->get('type');
        if (in_array($type, ['lost', 'found'], true)) {
            $item->setStatus($type);
        }

        $form = $this->createForm(ItemType::class, $item);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if (!$reportLimiter->create($user->getUserIdentifier())->consume()->isAccepted()) {
                throw new TooManyRequestsHttpException(message: 'Too many reports. Try again later.');
            }

            $file = $form->get('photoFile')->getData();
            if ($file) {
                $item->setPhoto($uploader->upload($file));
            }
            $em->persist($item);
            $em->flush();

            $this->addFlash('success', 'Your report is in the waiting list. It will be published after the admin approves it.');

            return $this->redirectToRoute('app_my_reports');
        }

        return $this->render('public/report.html.twig', ['form' => $form]);
    }
#[Route('/c/{id}', name: 'app_item_claim', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
public function claim(Item $item, Request $request, EntityManagerInterface $em, ClaimRepository $claims, RateLimiterFactory $claimLimiter): Response
{
    // Only published items can be claimed.
    if (!$item->isApproved()) {
        throw $this->createNotFoundException();
    }

    $user = $this->getUser();
    $isOwner = $user instanceof User && $item->getOwner() === $user;

    $blocked = null;
    if ($item->isResolved()) {
        $blocked = 'This item has already been returned to its owner.';
    } elseif ($this->isGranted('ROLE_ADMIN')) {
        $blocked = 'Administrators review the claims from the dashboard.';
    } elseif ($isOwner) {
        $blocked = 'This is your own report. You cannot claim it.';
    } elseif ($user instanceof User && $claims->findOneBy([
        'item' => $item,
        'claimant' => $user,
        'status' => Claim::STATUS_PENDING,
    ])) {
        $blocked = 'You already sent a claim for this item. The admin is checking it.';
    }

    $claim = new Claim();
    $claim->setItem($item);
    $claim->setClaimant($user);
    if ($user instanceof User) {
        $claim->setClaimantName((string) $user->getFullName());
        $claim->setClaimantEmail($user->getEmail());
    }

    $form = $this->createForm(PublicClaimType::class, $claim);
    $form->handleRequest($request);

    if (!$blocked && $form->isSubmitted() && $form->isValid()) {
        if (!$claimLimiter->create($user->getUserIdentifier())->consume()->isAccepted()) {
            throw new TooManyRequestsHttpException(message: 'Too many claims. Try again later.');
        }

        $em->persist($claim);
        $em->flush();

        $this->addFlash('success', 'Your claim was sent. The admin will check it and contact you by email.');

        return $this->redirectToRoute('app_my_claims');
    }

    return $this->render('public/claim.html.twig', [
        'item' => $item,
        'form' => $form,
        'blocked' => $blocked,
    ]);
}

}
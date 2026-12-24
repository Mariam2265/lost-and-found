<?php

namespace App\Controller;

use App\Entity\Claim;
use App\Repository\ClaimRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/my-claims')]
class MyClaimsController extends AbstractController
{
    #[Route('', name: 'app_my_claims', methods: ['GET'])]
    public function index(ClaimRepository $claims): Response
    {
        return $this->render('my_claims/index.html.twig', [
            'claims' => $claims->findBy(['claimant' => $this->getUser()], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/cancel', name: 'app_my_claim_cancel', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function cancel(Claim $claim, Request $request, EntityManagerInterface $em): Response
    {
        if ($claim->getClaimant() !== $this->getUser()
            || !$this->isCsrfTokenValid('cancel_claim' . $claim->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($claim->getStatus() === Claim::STATUS_PENDING) {
            $em->remove($claim);
            $em->flush();
            $this->addFlash('success', 'Your claim was cancelled.');
        }

        return $this->redirectToRoute('app_my_claims', [], Response::HTTP_SEE_OTHER);
    }
}

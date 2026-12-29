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

/**
 * Claims are created by members only. The administrator reviews and deletes them.
 */
#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/claim')]
final class ClaimController extends AbstractController
{
    use PaginatesLists;

    #[Route(name: 'app_claim_index', methods: ['GET'])]
    public function index(Request $request, ClaimRepository $claims): Response
    {
        $status = $request->query->get('status');
        $status = in_array($status, ['pending', 'approved', 'rejected'], true) ? $status : null;

        [$rows, $page, $pages] = $this->paginate($claims->findBy($status ? ['status' => $status] : [], ['createdAt' => 'DESC']), $request);

        return $this->render('claim/index.html.twig', [
            'claims' => $rows,
            'page' => $page,
            'pages' => $pages,
            'status' => $status,
        ]);
    }

    #[Route('/{id}', name: 'app_claim_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Claim $claim): Response
    {
        return $this->render('claim/show.html.twig', ['claim' => $claim]);
    }

    #[Route('/{id}', name: 'app_claim_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Claim $claim, EntityManagerInterface $em): Response
    {
        if ($this->isCsrfTokenValid('delete' . $claim->getId(), (string) $request->request->get('_token'))) {
            $em->remove($claim);
            $em->flush();
            $this->addFlash('success', 'Claim deleted.');
        }

        return $this->redirectToRoute('app_claim_index', [], Response::HTTP_SEE_OTHER);
    }
}

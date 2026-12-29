<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ClaimRepository;
use App\Repository\ItemRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[Route('/admin/user')]
class UserController extends AbstractController
{
    use PaginatesLists;

    #[Route('', name: 'app_user_index', methods: ['GET'])]
    public function index(Request $request, UserRepository $users): Response
    {
        [$rows, $page, $pages] = $this->paginate($users->findBy([], ['id' => 'ASC']), $request);

        return $this->render('user/index.html.twig', ['users' => $rows, 'page' => $page, 'pages' => $pages]);
    }

    #[Route('/{id}', name: 'app_user_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $user, ItemRepository $items, ClaimRepository $claims): Response
    {
        return $this->render('user/show.html.twig', [
            'member' => $user,
            'items' => $items->findBy(['owner' => $user], ['createdAt' => 'DESC']),
            'claims' => $claims->findBy(['claimant' => $user], ['createdAt' => 'DESC']),
        ]);
    }

    #[Route('/{id}/role', name: 'app_user_role', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function role(User $user, Request $request, EntityManagerInterface $em): Response
    {
        $this->guard($user, 'role', $request);

        $user->setRoles(in_array('ROLE_ADMIN', $user->getRoles(), true) ? ['ROLE_USER'] : ['ROLE_ADMIN']);
        $em->flush();
        $this->addFlash('success', 'Role updated.');

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/{id}/delete', name: 'app_user_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(User $user, Request $request, EntityManagerInterface $em): Response
    {
        $this->guard($user, 'delete_user', $request);

        $em->remove($user);
        $em->flush();
        $this->addFlash('success', 'Account deleted.');

        return $this->redirectToRoute('app_user_index', [], Response::HTTP_SEE_OTHER);
    }

    /** CSRF check, and an admin can never change or delete their own account here. */
    private function guard(User $user, string $action, Request $request): void
    {
        if ($user === $this->getUser()
            || !$this->isCsrfTokenValid($action . $user->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }
    }
}

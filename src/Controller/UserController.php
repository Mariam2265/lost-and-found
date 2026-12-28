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
#[Route('/admin/users')]
final class UserController extends AbstractController
{
    #[Route(name: 'app_user_index', methods: ['GET'])]
    public function index(UserRepository $users): Response
    {
        return $this->render('user/index.html.twig', ['users' => $users->findBy([], ['id' => 'ASC'])]);
    }

    #[Route('/{id}', name: 'app_user_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(User $user, ItemRepository $items, ClaimRepository $claims): Response
    {
        return $this->render('user/show.html.twig', [
            'member' => $user,
            'items' => $items->findBy(['owner' => $user]),
            'claims' => $claims->findBy(['claimant' => $user]),
        ]);
    }

    #[Route('/{id}/{action}', name: 'app_user_action', requirements: ['id' => '\d+', 'action' => 'role|delete'], methods: ['POST'])]
    public function action(User $user, string $action, Request $request, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('user'.$user->getId(), (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($user === $this->getUser()) {
            $this->addFlash('warning', 'You cannot change or delete your own account here.');
        } elseif ($action === 'delete') {
            $em->remove($user);
            $em->flush();
            $this->addFlash('success', 'User deleted.');
        } else {
            $user->setRoles(in_array('ROLE_ADMIN', $user->getRoles(), true) ? ['ROLE_USER'] : ['ROLE_ADMIN']);
            $em->flush();
            $this->addFlash('success', 'Role updated.');
        }

        return $this->redirectToRoute('app_user_index');
    }
}

<?php

namespace App\Controller;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
#[Route('/notifications')]
class NotificationController extends AbstractController
{
    #[Route('', name: 'app_notifications', methods: ['GET'])]
    public function index(NotificationRepository $repo, EntityManagerInterface $em): Response
    {
        $notifications = $repo->findBy(['recipient' => $this->getUser()], ['createdAt' => 'DESC'], 50);

        // Remember which ones were new, then mark everything as seen.
        $unreadIds = [];
        foreach ($notifications as $notification) {
            if (!$notification->isSeen()) {
                $unreadIds[] = $notification->getId();
                $notification->setSeen(true);
            }
        }
        $em->flush();

        return $this->render('notification/index.html.twig', [
            'notifications' => $notifications,
            'unreadIds' => $unreadIds,
        ]);
    }

    #[Route('/clear', name: 'app_notifications_clear', methods: ['POST'])]
    public function clear(Request $request, NotificationRepository $repo): Response
    {
        if ($this->isCsrfTokenValid('clear_notifications', (string) $request->request->get('_token'))) {
            $repo->deleteAllFor($this->getUser());
        }

        return $this->redirectToRoute('app_notifications');
    }

    #[Route('/{id}/delete', name: 'app_notification_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Notification $notification, Request $request, EntityManagerInterface $em): Response
    {
        if ($notification->getRecipient() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('notif' . $notification->getId(), (string) $request->request->get('_token'))) {
            $em->remove($notification);
            $em->flush();
        }

        return $this->redirectToRoute('app_notifications');
    }
}
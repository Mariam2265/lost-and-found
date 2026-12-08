<?php

namespace App\Twig;

use App\Entity\User;
use App\Repository\NotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private NotificationRepository $notifications,
        private Security $security,
    ) {
    }

    public function getFunctions(): array
    {
        return [new TwigFunction('unread_notifications', [$this, 'unreadCount'])];
    }

    public function unreadCount(): int
    {
        $user = $this->security->getUser();

        return $user instanceof User
            ? $this->notifications->count(['recipient' => $user, 'seen' => false])
            : 0;
    }
}
<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UrlGeneratorInterface $urls,
    ) {
    }

    /**
     * Prepares a notification. The caller must call flush() afterwards.
     */
    public function notify(?User $recipient, string $message, ?string $route = null, array $params = [], string $type = 'info'): void
    {
        if (!$recipient) {
            return;
        }

        $notification = new Notification();
        $notification
            ->setRecipient($recipient)
            ->setMessage(mb_substr($message, 0, 255))
            ->setType($type);

        if ($route) {
            $notification->setLink($this->urls->generate($route, $params));
        }

        $this->em->persist($notification);
    }
}
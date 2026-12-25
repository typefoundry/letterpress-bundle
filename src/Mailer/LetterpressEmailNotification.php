<?php

namespace Typefoundry\LetterpressBundle\Mailer;

use Symfony\Component\Notifier\Message\EmailMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;

/**
 * The e-mail of a Notification of the Notifier built by Letterpress (NotificationEmail):
 *
 *     final class OrderPaid extends Notification implements EmailNotificationInterface
 *     {
 *         use LetterpressEmailNotification;
 *     }
 *
 *     $notifier->send(new OrderPaid('Order #1042 is paid'), new Recipient('admin@example.com'));
 *
 * Change the e-mail in asEmailMessage(): $message = $this->letterpressEmail($recipient);
 * $message->getMessage()->action('Open it', $url).
 *
 * @phpstan-require-extends Notification
 */
trait LetterpressEmailNotification
{
    public function asEmailMessage(EmailRecipientInterface $recipient, ?string $transport = null): ?EmailMessage
    {
        return $this->letterpressEmail($recipient);
    }

    protected function letterpressEmail(EmailRecipientInterface $recipient): EmailMessage
    {
        \assert($this instanceof Notification);

        return NotificationEmail::fromNotification($this, $recipient);
    }
}

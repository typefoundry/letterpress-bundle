<?php

namespace Typefoundry\LetterpressBundle\Mailer;

use Symfony\Bridge\Twig\Mime\NotificationEmail as SymfonyNotificationEmail;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Header\Headers;
use Symfony\Component\Mime\Part\AbstractPart;
use Symfony\Component\Notifier\Message\EmailMessage;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\EmailRecipientInterface;

/**
 * The NotificationEmail of Symfony built by Letterpress: its template is @email/letterpress/notification/body.html.twig,
 * in the theme of the e-mails of the application, with the dark mode and Outlook; its text version is made of it.
 * It needs neither twig/inky-extra, twig/cssinliner-extra nor twig/markdown-extra, which the one of Symfony requires.
 *
 *     $mailer->send((new NotificationEmail())
 *         ->to('admin@example.com')
 *         ->subject('A new order')
 *         ->markdown('Order **#1042** is paid.')
 *         ->action('Open it', $url)
 *         ->importance(NotificationEmail::IMPORTANCE_HIGH));
 *
 * A Notification of the Notifier is sent as one by LetterpressEmailNotification.
 */
class NotificationEmail extends SymfonyNotificationEmail
{
    public const THEME = 'letterpress';

    final public function __construct(?Headers $headers = null, ?AbstractPart $body = null)
    {
        // The constructor of the NotificationEmail of Symfony requires Inky and the CSS inliner of Twig: not used here
        TemplatedEmail::__construct($headers, $body);
        $this->theme(self::THEME);
    }

    public static function asPublicEmail(?Headers $headers = null, ?AbstractPart $body = null): static
    {
        return (new static($headers, $body))->markAsPublic();
    }

    /**
     * The content as Markdown, rendered by the <Markdown> of Letterpress: no twig/markdown-extra.
     */
    public function markdown(string $content): static
    {
        return $this->context(['content' => $content, 'markdown' => true]);
    }

    /**
     * The text version is the one Letterpress makes of the HTML, unless a text template is given.
     */
    public function getTextTemplate(): ?string
    {
        return TemplatedEmail::getTextTemplate();
    }

    /**
     * The e-mail of a Notification, as EmailMessage::fromNotification() makes it, with this class.
     */
    public static function fromNotification(Notification $notification, EmailRecipientInterface $recipient): EmailMessage
    {
        $email = (new static())
            ->to($recipient->getEmail())
            ->subject($notification->getSubject())
            ->content($notification->getContent() ?: $notification->getSubject())
            ->importance($notification->getImportance());
        if (null !== $exception = $notification->getException()) {
            $email->exception($exception);
        }

        return new EmailMessage($email);
    }
}

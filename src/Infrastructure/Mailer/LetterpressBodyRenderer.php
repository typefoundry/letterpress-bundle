<?php

namespace Typefoundry\LetterpressBundle\Infrastructure\Mailer;

use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bridge\Twig\Mime\WrappedTemplatedEmail;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Component\Mime\Exception\InvalidArgumentException;
use Symfony\Component\Mime\Message;
use Symfony\Component\Translation\LocaleSwitcher;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Typefoundry\Letterpress\TemplateSyntax;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\Letterpress\Twig\TemplateEmailFinder;

/**
 * The body of a TemplatedEmail of Symfony Mailer whose HTML template is an e-mail of Letterpress (it starts with <Html>
 * or with a component that renders it): built by Letterpress, the CSS inlined, with its text version and its checks.
 * The other templated e-mails are rendered by the renderer of Symfony, as before. It decorates twig.mime_body_renderer:
 *
 *     $mailer->send((new TemplatedEmail())
 *         ->to($user->getEmail())
 *         ->subject('Your order is paid')
 *         ->htmlTemplate('emails/orders/order_paid.html.twig')
 *         ->context(['order' => $order]));
 *
 * As the renderer of Symfony: "email" is the e-mail in the template (email.subject), the locale of the e-mail is the
 * one of the translations while it is built, a text template of its own wins over the text version. With Messenger
 * the e-mail is built by the worker, when the transport sends it: its context is serialized into the queue.
 */
final class LetterpressBodyRenderer implements BodyRendererInterface
{
    /** The text templates of the theme of the notifications of Letterpress: their text is the text version */
    private const NOTIFICATION_TEMPLATES = '@email/letterpress/';

    /** @var array<string, bool> template → an e-mail of Letterpress */
    private array $isEmail = [];

    public function __construct(
        private readonly BodyRendererInterface $inner,
        private readonly EmailRenderer $renderer,
        private readonly FilesystemLoader $loader,
        private readonly TemplateEmailFinder $emails,
        private readonly ?Environment $twig = null,
        private readonly ?LocaleSwitcher $localeSwitcher = null,
    ) {
    }

    public function render(Message $message): void
    {
        $template = $message instanceof TemplatedEmail && !$message->isRendered() ? $message->getHtmlTemplate() : null;
        if (null === $template || !$this->isLetterpressEmail($template)) {
            $this->inner->render($message);

            return;
        }

        $build = function () use ($message, $template): void {
            $context = $message->getContext();
            if (isset($context['email'])) {
                throw new InvalidArgumentException(\sprintf('A "%s" context cannot have an "email" entry as this is a reserved variable.', get_debug_type($message)));
            }
            if (null !== $this->twig) {
                $context['email'] = new WrappedTemplatedEmail($this->twig, $message);
            }

            $built = $this->renderer->renderHtmlAndText($template, $context, TemplateSyntax::NONE);
            $message->html($built->html);

            $textTemplate = $message->getTextTemplate();
            if (null !== $textTemplate && null !== $this->twig && !str_starts_with($textTemplate, self::NOTIFICATION_TEMPLATES)) {
                $message->text($this->twig->render($textTemplate, $context));
            } else {
                $message->text($built->text);
            }
            $message->markAsRendered();
        };

        $locale = $message->getLocale();
        if (null !== $locale && null !== $this->localeSwitcher) {
            $this->localeSwitcher->runWithLocale($locale, $build);

            return;
        }
        $build();
    }

    private function isLetterpressEmail(string $template): bool
    {
        if (isset($this->isEmail[$template])) {
            return $this->isEmail[$template];
        }
        if (!$this->loader->exists($template)) {
            return $this->isEmail[$template] = false;
        }
        $source = $this->loader->getSourceContext($template)->getCode();
        foreach ([...$this->loader->getPaths(), ''] as $root) {
            if ($this->emails->isEmail($source, rtrim($root, '/'))) {
                return $this->isEmail[$template] = true;
            }
        }

        return $this->isEmail[$template] = false;
    }
}

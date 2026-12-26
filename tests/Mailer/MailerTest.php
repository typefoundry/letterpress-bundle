<?php

namespace Typefoundry\LetterpressBundle\Tests\Mailer;

use PHPUnit\Framework\TestCase;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mailer\EventListener\MessageListener;
use Symfony\Component\Mailer\Mailer;
use Symfony\Component\Mailer\Messenger\MessageHandler;
use Symfony\Component\Mailer\Messenger\SendEmailMessage;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Mime\BodyRendererInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\Notifier\Channel\EmailChannel;
use Symfony\Component\Notifier\Notification\EmailNotificationInterface;
use Symfony\Component\Notifier\Notification\Notification;
use Symfony\Component\Notifier\Recipient\Recipient;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Typefoundry\LetterpressBundle\LetterpressBundle;
use Typefoundry\LetterpressBundle\Mailer\LetterpressEmailNotification;
use Typefoundry\LetterpressBundle\Mailer\NotificationEmail;

/**
 * Symfony Mailer, the Notifier and Messenger with the e-mails of Letterpress: the bundle decorates the renderer of
 * TemplatedEmail of TwigBundle.
 */
final class MailerTest extends TestCase
{
    private static ?BodyRendererInterface $renderer = null;

    public function testATemplatedEmailOfLetterpressIsBuiltByIt(): void
    {
        $email = (new TemplatedEmail())->subject('Order #1 is paid')->htmlTemplate('emails/order.html.twig')->context(['name' => 'Ann']);
        self::renderer()->render($email);

        $html = (string) $email->getHtmlBody();
        // The e-mail of Letterpress: its components, the CSS inlined, email.subject of Symfony in the template
        self::assertStringContainsString('<!DOCTYPE html', $html);
        self::assertMatchesRegularExpression('/<h1 style="[^"]+">Order #1 is paid<\/h1>/', $html);
        self::assertStringContainsString('<a href="https://shop.test/orders/1"', $html);
        // Its text version, made of the HTML
        self::assertStringContainsString('Hi Ann, your order is paid.', (string) $email->getTextBody());
        self::assertStringContainsString('View the order (https://shop.test/orders/1)', (string) $email->getTextBody());
        self::assertTrue($email->isRendered());
    }

    public function testAnEmailOfAnotherTemplateFolderOfTwig(): void
    {
        // twig.paths and the templates of the bundles
        $email = (new TemplatedEmail())->htmlTemplate('@Shop/welcome.html.twig')->context(['name' => 'Ann']);
        self::renderer()->render($email);

        self::assertStringNotContainsString('<Button', (string) $email->getHtmlBody());
        self::assertSame('Hi Ann (https://shop.test)', $email->getTextBody());
    }

    public function testTheOtherTemplatesAreRenderedBySymfony(): void
    {
        $email = (new TemplatedEmail())->htmlTemplate('plain.html.twig')->context(['name' => 'Ann']);
        self::renderer()->render($email);

        self::assertSame("<p>Hi Ann</p>\n", $email->getHtmlBody());
    }

    public function testNotificationEmailWithoutInky(): void
    {
        $email = (new NotificationEmail())
            ->subject('A new order')
            ->markdown('Order **#1042** is paid.')
            ->action('Open it', 'https://shop.test/admin/orders/1042')
            ->importance(NotificationEmail::IMPORTANCE_HIGH);
        self::renderer()->render($email);

        $html = (string) $email->getHtmlBody();
        self::assertStringContainsString('Order <strong>#1042</strong> is paid.', $html);
        self::assertMatchesRegularExpression('/<a href="https:\/\/shop.test\/admin\/orders\/1042"[^>]*style="/', $html);
        self::assertMatchesRegularExpression('/color:#b45309[^"]*">high/', $html);
        self::assertStringContainsString('Notification email sent by Symfony', $html);
        self::assertStringContainsString('A new order', (string) $email->getTextBody());
    }

    public function testANotificationOfTheNotifier(): void
    {
        $transport = new CapturingTransport(self::dispatcher());
        (new EmailChannel($transport, null, 'shop@example.com'))->notify(new OrderPaid('Order #1042 is paid'), new Recipient('admin@example.com'));

        $sent = $transport->sent[0];
        self::assertInstanceOf(NotificationEmail::class, $sent);
        self::assertSame('admin@example.com', $sent->getTo()[0]->getAddress());
        self::assertMatchesRegularExpression('/<h1 style="[^"]+">Order #1042 is paid<\/h1>/', (string) $sent->getHtmlBody());
    }

    public function testThroughMessengerTheWorkerBuildsTheEmail(): void
    {
        $transport = new CapturingTransport(self::dispatcher());
        $bus = new CapturingBus();
        (new Mailer($transport, $bus, self::dispatcher()))->send(
            (new TemplatedEmail())->from('shop@example.com')->to('ann@example.com')->subject('Order #2 is paid')->htmlTemplate('emails/order.html.twig')->context(['name' => 'Ann']),
        );

        // The queue gets the e-mail not built, serialized; the worker builds it as its transport sends it
        $queued = $bus->messages[0];
        self::assertInstanceOf(SendEmailMessage::class, $queued);
        self::assertInstanceOf(TemplatedEmail::class, $queued->getMessage());
        self::assertFalse($queued->getMessage()->isRendered());
        $fromQueue = unserialize(serialize($queued));
        self::assertInstanceOf(SendEmailMessage::class, $fromQueue);

        (new MessageHandler($transport))($fromQueue);

        $sent = $transport->sent[0];
        self::assertInstanceOf(Email::class, $sent);
        self::assertMatchesRegularExpression('/<h1 style="[^"]+">Order #2 is paid<\/h1>/', (string) $sent->getHtmlBody());
        self::assertStringContainsString('Hi Ann, your order is paid.', (string) $sent->getTextBody());
    }

    public function testTheDecoratorCanBeTurnedOff(): void
    {
        self::assertInstanceOf(BodyRenderer::class, self::container(['templated_emails' => false])->get('test.body_renderer'));
    }

    private static function dispatcher(): EventDispatcher
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addSubscriber(new MessageListener(null, self::renderer()));

        return $dispatcher;
    }

    private static function renderer(): BodyRendererInterface
    {
        if (null === self::$renderer) {
            $renderer = self::container()->get('test.body_renderer');
            self::assertInstanceOf(BodyRendererInterface::class, $renderer);
            self::$renderer = $renderer;
        }

        return self::$renderer;
    }

    /**
     * The bundle with the Twig and the renderer of TemplatedEmail TwigBundle gives an application.
     *
     * @param array<string, mixed> $config
     */
    private static function container(array $config = []): ContainerBuilder
    {
        $cacheDirectory = sys_get_temp_dir().'/letterpress-mailer-test-'.bin2hex(random_bytes(4));
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.cache_dir' => $cacheDirectory,
            'kernel.build_dir' => $cacheDirectory,
            'kernel.debug' => true,
            'kernel.environment' => 'test',
            'kernel.project_dir' => __DIR__.'/Fixtures',
            'kernel.bundles' => [],
            'kernel.bundles_metadata' => [],
        ]));
        $bundle = new LetterpressBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $container->registerExtension($extension);
        $bundle->build($container);
        $container->loadFromExtension('letterpress', ['paths' => [__DIR__.'/Fixtures/templates' => null]] + $config);
        $container->register('cache.email_test', ArrayAdapter::class);

        // As TwigBundle registers them
        $container->register('twig.loader.native_filesystem', FilesystemLoader::class)
            ->addMethodCall('addPath', [__DIR__.'/Fixtures/shop', 'Shop'])
            ->addMethodCall('addPath', [__DIR__.'/Fixtures/templates/']);
        $container->setAlias('twig.loader', 'twig.loader.native_filesystem');
        $container->register('twig', Environment::class)->setArguments([new Reference('twig.loader')]);
        $container->register('twig.mime_body_renderer', BodyRenderer::class)->setArguments([new Reference('twig')]);
        $container->setAlias('test.body_renderer', 'twig.mime_body_renderer')->setPublic(true);

        $container->compile();

        return $container;
    }
}

final class OrderPaid extends Notification implements EmailNotificationInterface
{
    use LetterpressEmailNotification;
}

final class CapturingTransport extends AbstractTransport
{
    /** @var list<\Symfony\Component\Mime\RawMessage> */
    public array $sent = [];

    protected function doSend(SentMessage $message): void
    {
        $this->sent[] = $message->getOriginalMessage();
    }

    public function __toString(): string
    {
        return 'capture://';
    }
}

final class CapturingBus implements MessageBusInterface
{
    /** @var list<object> */
    public array $messages = [];

    public function dispatch(object $message, array $stamps = []): Envelope
    {
        $this->messages[] = $message;

        return new Envelope($message, $stamps);
    }
}

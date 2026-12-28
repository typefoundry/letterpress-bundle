<?php

namespace Typefoundry\LetterpressBundle\Tests\Bundle;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Typefoundry\Letterpress\Inspection\Profile\RenderProfile;
use Typefoundry\Letterpress\TemplateSyntax;
use Typefoundry\Letterpress\Theme\Theme;
use Typefoundry\Letterpress\Theme\Themes;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection\ThemeConfig;
use Typefoundry\LetterpressBundle\LetterpressBundle;
use Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures\Greeting;
use Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures\GreetingTexts;
use Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures\Offer;
use Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures\WelcomeEmail;

final class LetterpressBundleTest extends TestCase
{
    public function testComponentServicesAndBuiltinComponents(): void
    {
        $renderer = $this->container()->get(EmailRenderer::class);
        self::assertInstanceOf(EmailRenderer::class, $renderer);

        $html = $renderer->render('email.html.twig', ['name' => 'Ann'], TemplateSyntax::SIMPLE);

        // The component got its dependency, a new object for each tag
        self::assertStringContainsString('<p class="greeting">Hello, Ann!</p>', $html);
        self::assertStringContainsString('<p class="greeting">Hello, Bob!</p>', $html);
        // A built-in component with its defaults inlined, the substitution kept, the color of the theme
        self::assertMatchesRegularExpression('/<a href="\{\{Url\}\}" target="_blank" style="[^"]*display:inline-block/', $html);
        self::assertStringContainsString('color:#000000', $html);
    }

    public function testAComponentWithItsDataInTheConstructor(): void
    {
        $renderer = $this->container()->get(EmailRenderer::class);
        self::assertInstanceOf(EmailRenderer::class, $renderer);

        $html = $renderer->render('offers.html.twig', ['offer' => new Offer('Lamp')]);

        self::assertStringContainsString('<p class="offer">Lamp</p>', $html);
        self::assertStringContainsString('<p class="offer">Book</p>', $html);
    }

    public function testTheEmailClassesAreNotServices(): void
    {
        $container = $this->container();

        self::assertFalse($container->has(WelcomeEmail::class));
        self::assertSame([WelcomeEmail::class], $container->getParameter(LetterpressBundle::EMAILS_PARAMETER));
    }

    public function testTheToolsAreOfAnotherBundle(): void
    {
        // In debug too: the bundle alone has no preview, no profiler panel and no commands
        $container = $this->container();
        self::assertSame([], $container->findTaggedServiceIds('console.command'));
        self::assertSame([], $container->findTaggedServiceIds('data_collector'));
        self::assertSame([], $container->findTaggedServiceIds('controller.service_arguments'));

        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unrecognized option "preview"');
        $this->container(config: ['preview' => ['locales' => ['en']]]);
    }

    public function testThemesExtend(): void
    {
        $container = $this->container(
            ['colors' => ['primary' => '#4f46e5'], 'components' => ['Button' => ['padding' => '14px 28px']]],
            [
                'promo' => ['colors' => ['primary' => '#c2410c'], 'components' => ['Button' => ['radius' => 999]], 'tailwind_css' => '@utility font-15 { font-size: 15px; }'],
                'promo-night' => ['extends' => 'promo', 'colors' => ['surface' => '#18181b', 'text' => '#e4e4e7']],
            ],
        );
        $night = $container->get(Themes::class)->get('promo-night');

        // From promo, then from the default theme
        self::assertSame('#c2410c', $night->color('primary'));
        self::assertSame('#18181b', $night->color('surface'));
        // The maps are merged at every level: the radius of promo, the padding of the default theme
        self::assertSame(999, $night->components['Button']['radius']);
        self::assertSame('14px 28px', $night->components['Button']['padding']);
        // The Tailwind of promo, after the @theme of the tokens
        self::assertStringEndsWith("\n@utility font-15 { font-size: 15px; }", $night->tailwindTheme());
        self::assertStringNotContainsString('font-15', $container->get(Themes::class)->get('shop')->tailwindTheme());
    }

    public function testTheRulesOfTheCssOfAThemeReplaceTheOnesOfTheThemeItExtends(): void
    {
        $shop = ThemeConfig::mergeTheme(ThemeConfig::themeDefaults(), ['stylesheet' => '.sheet { padding: 32px; } .Button { border-radius: 8px; }']);
        $promo = ThemeConfig::mergeTheme($shop, ['stylesheet' => '.Button { border-radius: 999px; }']);
        $plain = ThemeConfig::mergeTheme($shop, ['stylesheet' => '']);

        // .sheet of the parent stays, .Button of the child replaces the one of the parent
        self::assertSame(".sheet { padding: 32px; }\n.Button { border-radius: 999px; }", $promo['stylesheet']);
        self::assertSame($shop['stylesheet'], $plain['stylesheet']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, array<string, mixed>>, string}>
     */
    public static function invalidThemes(): iterable
    {
        yield 'not hex' => [['colors' => ['primary' => 'oklch(60% 0.2 270)']], [], 'themes.shop:'."\n".'- colors.primary: "oklch(60% 0.2 270)" is not a hex color'];
        yield 'unknown parent' => [[], ['night' => ['extends' => 'promoo'], 'promo' => []], 'themes.night.extends: no theme "promoo" (did you mean "promo"?)'];
        yield 'a cycle' => [[], ['a' => ['extends' => 'b'], 'b' => ['extends' => 'a']], 'the themes extend each other: a → b → a'];
        yield 'the default one extends' => [['extends' => 'promo'], ['promo' => []], 'the default theme extends no theme'];
        yield 'a typo of a component' => [['components' => ['Buton' => ['radius' => 9]]], [], 'themes.shop.components.Buton: no component <Buton>. Did you mean <Button>?'];
        yield 'a typo of a token' => [['variants' => ['Button' => ['ghost' => ['background' => 'surfce']]]], [], 'themes.shop.variants.Button.ghost.background: "surfce" is neither a color token'];
    }

    /**
     * @param array<string, mixed>                $theme
     * @param array<string, array<string, mixed>> $themes
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidThemes')]
    public function testInvalidThemes(array $theme, array $themes, string $message): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage($message);

        $this->container($theme, $themes);
    }

    public function testAThemeHasNoBrand(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Unrecognized option "brand"');

        $this->container(['brand' => ['name' => 'Shop']]);
    }

    public function testCache(): void
    {
        $container = $this->container(config: ['cache' => ['pool' => 'cache.email_test']]);
        $renderer = $container->get(EmailRenderer::class);
        self::assertInstanceOf(EmailRenderer::class, $renderer);

        $first = $renderer->renderHtmlAndText(new WelcomeEmail('Ann'));
        $second = $renderer->renderHtmlAndText(new WelcomeEmail('Ann'));

        // An e-mail of substitutions: built once
        self::assertNotNull($first->profile);
        self::assertNotNull($second->profile);
        self::assertArrayNotHasKey(RenderProfile::STEP_CACHE, $first->profile->steps);
        self::assertArrayHasKey(RenderProfile::STEP_CACHE, $second->profile->steps);
        self::assertSame($first->html, $second->html);

        // Without a pool: no cache
        self::assertFalse($this->container()->has('letterpress.render_cache'));
    }

    public function testTheme(): void
    {
        $theme = $this->container([
            'colors' => ['on-primary' => '#000000'],
            'dark_colors' => ['background' => '#18181b', 'surface' => '#27272a'],
            'heading_font_family' => 'Georgia, serif',
            'headings' => [1 => ['size' => 32, 'mobile_size' => 26]],
            'spacing' => ['gutter' => 20],
            'fonts' => [['family' => 'Inter', 'url' => 'https://a.test/inter.woff2']],
            'components' => ['Button' => ['radius' => 999, 'dark:background' => 'surface']],
            'variants' => ['Button' => ['outline' => ['background' => 'surface', 'color' => 'primary']]],
        ])->get(Theme::class);
        self::assertInstanceOf(Theme::class, $theme);

        self::assertSame(['background' => '#18181b', 'surface' => '#27272a'], $theme->darkColors);
        self::assertSame('Georgia, serif', $theme->headingFontFamily);
        self::assertSame(['size' => 32, 'lineHeight' => 36, 'weight' => 'bold', 'mobileSize' => 26], $theme->headings[1]);
        self::assertSame('20 16', $theme->space('gutter md'));
        self::assertSame('woff2', $theme->fonts[0]['format']);
        // The keys of the props are kept as they are: dark:background, not dark_background
        self::assertSame(['Button' => ['radius' => 999, 'dark:background' => 'surface']], $theme->components);
        self::assertSame(['outline' => ['background' => 'surface', 'color' => 'primary']], $theme->variants['Button']);
    }

    public function testThemesExtendTheDefaultOne(): void
    {
        $themes = $this->container(
            ['colors' => ['primary' => '#111111'], 'radius' => 8],
            ['promo' => ['colors' => ['success' => '#ea580c']]],
        )->get(Themes::class);
        self::assertInstanceOf(Themes::class, $themes);

        self::assertSame(['shop', 'promo'], $themes->names());
        self::assertSame('shop', $themes->getDefaultName());
        // promo: its own color, the rest of shop
        self::assertSame('#ea580c', $themes->get('promo')->color('success'));
        self::assertSame('#111111', $themes->get('promo')->color('primary'));
        self::assertSame(8, $themes->get('promo')->radius);
    }

    /**
     * @param array<string, mixed>                $theme  the default theme, "shop"
     * @param array<string, array<string, mixed>> $themes the others
     * @param array<string, mixed>                $config more configuration of the bundle
     */
    private function container(array $theme = ['colors' => ['on-primary' => '#000000']], array $themes = [], array $config = []): ContainerBuilder
    {
        $cacheDirectory = sys_get_temp_dir().'/letterpress-bundle-test-'.bin2hex(random_bytes(4));
        $container = new ContainerBuilder(new ParameterBag([
            'kernel.cache_dir' => $cacheDirectory,
            'kernel.build_dir' => $cacheDirectory,
            'kernel.debug' => true,
            'kernel.environment' => 'test',
            'kernel.project_dir' => __DIR__,
            'kernel.bundles' => [],
            'kernel.bundles_metadata' => [],
        ]));

        $bundle = new LetterpressBundle();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);
        $container->registerExtension($extension);
        $bundle->build($container);

        $container->loadFromExtension('letterpress', [
            'paths' => [__DIR__.'/Fixtures/templates' => null],
            'themes' => ['shop' => ['default' => true] + $theme] + $themes,
        ] + $config);
        $container->register(GreetingTexts::class);
        $container->register('cache.email_test', ArrayAdapter::class);
        // As the resource loading of an application makes it: an autoconfigured definition
        $container->register(WelcomeEmail::class)->setAutoconfigured(true);
        $container->register(Greeting::class)->setAutowired(true)->setAutoconfigured(true);
        // As the resource of src/ registers it: its constructor takes data, not services
        $container->register(Offer::class)->setAutowired(true)->setAutoconfigured(true);

        $container->compile();

        return $container;
    }
}

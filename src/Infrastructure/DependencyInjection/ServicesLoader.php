<?php

namespace Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection;

use Composer\InstalledVersions;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Resource\DirectoryResource;
use Symfony\Component\Config\Resource\FileResource;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\Mime\BodyRendererInterface;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Typefoundry\Letterpress\Component\AsEmailComponent;
use Typefoundry\Letterpress\Component\BuiltinComponents;
use Typefoundry\Letterpress\Component\ComponentContextFactory;
use Typefoundry\Letterpress\Component\ComponentRegistry;
use Typefoundry\Letterpress\Css\CssProviderInterface;
use Typefoundry\Letterpress\Css\HtmlMinifier;
use Typefoundry\Letterpress\Css\ResponsiveCssProvider;
use Typefoundry\Letterpress\Css\ThemeCssProvider;
use Typefoundry\Letterpress\Email\AsEmail;
use Typefoundry\Letterpress\Infrastructure\Cache\RenderCache;
use Typefoundry\Letterpress\Infrastructure\Css\FileCssProvider;
use Typefoundry\Letterpress\Infrastructure\Css\Tailwind\TailwindCssProvider;
use Typefoundry\Letterpress\Theme\Theme;
use Typefoundry\Letterpress\Theme\ThemeCss;
use Typefoundry\Letterpress\Theme\Themes;
use Typefoundry\Letterpress\Twig\BuiltinTemplates;
use Typefoundry\Letterpress\Twig\ComponentPreLexer;
use Typefoundry\Letterpress\Twig\EmailEnvironmentFactory;
use Typefoundry\Letterpress\Twig\EmailRenderer;
use Typefoundry\Letterpress\Twig\SubstitutionAliases;
use Typefoundry\Letterpress\Twig\TemplateEmailFinder;
use Typefoundry\Letterpress\Twig\TwigTemplateExists;
use Typefoundry\Letterpress\Utm\UtmTagger;
use Typefoundry\LetterpressBundle\Infrastructure\Mailer\LetterpressBodyRenderer;
use Typefoundry\LetterpressBundle\LetterpressBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\inline_service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;
use function Symfony\Component\DependencyInjection\Loader\Configurator\tagged_iterator;

/**
 * The services of the bundle by its configuration: the Twig of the e-mails, the components, the CSS, the themes,
 * the cache.
 *
 * @internal
 */
final class ServicesLoader
{
    /**
     * @param array{
     *     paths: array<string, ?string>,
     *     tag_prefixes: list<string>,
     *     bare_tags: bool,
     *     themes: array<string, array{default: bool, extends: ?string, colors: array<string, string>, font_family: string, font_size: int, line_height: int,
     *         container_width: int, mobile_breakpoint: int, radius: int, button_padding: string,
     *         dark_colors: array<string, string>, heading_font_family: ?string,
     *         headings: array<int|string, array<string, int|string>>, spacing: array<string, int>,
     *         fonts: list<array<string, mixed>>, components: array<string, array<string, mixed>>,
     *         variants: array<string, array<string, array<string, mixed>>>, tailwind_css: ?string}>,
     *     builtin_components: bool,
     *     anonymous_template_directory: string,
     *     substitution_aliases: array{variable: array{string, string}, block: array{string, string}},
     *     css_frameworks: list<string>,
     *     templated_emails: bool, minify: bool,
     *     twig_extensions: list<string>,
     *     utm: array{parameters: array<string, string>, domains: list<string>},
     *     cache: array{pool: ?string, html: string, css: bool, lifetime: ?int},
     * } $config
     */
    public static function load(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $builder->registerAttributeForAutoconfiguration(
            AsEmailComponent::class,
            static function (ChildDefinition $definition, AsEmailComponent $attribute, \Reflector $class): void {
                // As #[AsTwigComponent]: the name of the class, its template in the directory of the anonymous components
                $name = $attribute->name ?? ($class instanceof \ReflectionClass ? $class->getShortName() : null);
                $definition->addTag(LetterpressBundle::COMPONENT_TAG, ['name' => $name, 'template' => $attribute->template]);
                // A new object for each <…>: its properties are filled by the props
                $definition->setShared(false);
            },
        );
        // The e-mail classes: data, not services, their definitions are removed (EmailClassPass)
        $builder->registerAttributeForAutoconfiguration(
            AsEmail::class,
            static function (ChildDefinition $definition): void {
                $definition->addTag(LetterpressBundle::EMAIL_TAG);
            },
        );
        $builder->registerForAutoconfiguration(CssProviderInterface::class)->addTag(LetterpressBundle::CSS_PROVIDER_TAG);

        $builder->setParameter(LetterpressBundle::TAG_PREFIXES_PARAMETER, array_values(array_unique([ComponentPreLexer::DEFAULT_PREFIX, ...$config['tag_prefixes']])));

        $services = $container->services();

        // The themes: the one with "default: true" (or the only one) over the defaults of Theme, the others over it
        $default = array_key_first(array_filter($config['themes'], static fn (array $theme): bool => $theme['default']))
            ?? array_key_first($config['themes'])
            ?? Themes::DEFAULT;
        $themes = ThemeConfig::resolveThemes($config['themes'], $default);
        $themeServices = [];
        foreach ($themes as $name => $theme) {
            $id = $name === $default ? LetterpressBundle::THEME_ID : LetterpressBundle::THEME_ID.'.'.$name;
            $services->set($id, Theme::class)->args(ThemeConfig::themeArguments($theme));
            $themeServices[$name] = service($id);
        }
        $services->set(LetterpressBundle::THEMES_ID, Themes::class)->args([$themeServices, $default]);
        $services->alias(Themes::class, LetterpressBundle::THEMES_ID)->public();
        $services->alias(Theme::class, LetterpressBundle::THEME_ID)->public();

        $loader = $services->set(LetterpressBundle::TWIG_LOADER_ID, FilesystemLoader::class);
        foreach (self::templatePaths($config['paths'], $builder) as $path => $namespace) {
            $loader->call('addPath', [$path, $namespace ?? FilesystemLoader::MAIN_NAMESPACE]);
        }
        // The e-mails of the bundle: @email/letterpress/notification/body.html.twig of NotificationEmail
        $loader->call('addPath', [\dirname(__DIR__, 3).'/templates/email', 'email']);

        $services->set(LetterpressBundle::REGISTRY_ID, ComponentRegistry::class)
            ->args([
                [],
                $config['anonymous_template_directory'],
                $config['builtin_components'] ? BuiltinTemplates::templates() : [],
                inline_service(TwigTemplateExists::class)->args([service(LetterpressBundle::TWIG_LOADER_ID)]),
                $config['builtin_components'] ? BuiltinComponents::classes() : [],
            ]);
        $services->set(LetterpressBundle::COMPONENT_FACTORY_ID, ContainerComponentFactory::class)
            // The locator is set by EmailComponentPass
            ->args([null]);
        $services->set(LetterpressBundle::COMPONENT_CONTEXT_FACTORY_ID, ComponentContextFactory::class)
            ->args([service(LetterpressBundle::REGISTRY_ID), service(LetterpressBundle::COMPONENT_FACTORY_ID)]);

        $services->set('letterpress.substitution_aliases', SubstitutionAliases::class)
            ->args([$config['substitution_aliases']['variable'], $config['substitution_aliases']['block']]);

        $services->set(LetterpressBundle::TWIG_ID, Environment::class)
            ->factory([EmailEnvironmentFactory::class, 'create'])
            ->args([
                service(LetterpressBundle::TWIG_LOADER_ID),
                service(LetterpressBundle::COMPONENT_CONTEXT_FACTORY_ID),
                service('letterpress.substitution_aliases'),
                [
                    'cache' => '%kernel.cache_dir%/letterpress/twig',
                    'debug' => '%kernel.debug%',
                    'auto_reload' => '%kernel.debug%',
                    'strict_variables' => true,
                ],
                array_map(static fn (string $id) => service($id), $config['twig_extensions']),
                service(LetterpressBundle::THEMES_ID),
                [ComponentPreLexer::DEFAULT_PREFIX, ...$config['tag_prefixes']],
                $config['bare_tags'],
            ]);

        // In this order: the fixed defaults of the components, the theme, the stylesheets, Tailwind, the others
        if ($config['builtin_components']) {
            $services->set('letterpress.css_provider.builtin_components', FileCssProvider::class)
                ->args([[BuiltinComponents::stylesheet()]])
                ->tag(LetterpressBundle::CSS_PROVIDER_TAG, ['priority' => 300]);
            $services->set('letterpress.css_provider.theme', ThemeCssProvider::class)
                ->args([service(LetterpressBundle::THEMES_ID)])
                ->tag(LetterpressBundle::CSS_PROVIDER_TAG, ['priority' => 200]);
            $services->set('letterpress.css_provider.responsive', ResponsiveCssProvider::class)
                ->args([service(LetterpressBundle::THEMES_ID)])
                ->tag(LetterpressBundle::CSS_PROVIDER_TAG, ['priority' => 150]);
        }
        // The CSS frameworks: after the theme, their classes win; another one than tailwind is the id of a
        // service of CssFrameworkInterface, made a CSS provider by EmailComponentPass
        foreach (array_values(array_unique($config['css_frameworks'])) as $index => $framework) {
            if (LetterpressBundle::TAILWIND === $framework) {
                if (!class_exists(\TailwindPHP\tw::class)) {
                    throw new InvalidConfigurationException('letterpress.css_frameworks: tailwind needs "composer require tailwindphp/tailwindphp".');
                }
                $services->set('letterpress.css_provider.tailwind', TailwindCssProvider::class)
                    ->args([
                        '$stateCacheFile' => '%kernel.cache_dir%/letterpress/tailwind-state.php',
                        '$theme' => service(LetterpressBundle::THEMES_ID),
                        '$cache' => null !== $config['cache']['pool'] ? service(LetterpressBundle::CACHE_ID) : null,
                    ])
                    ->tag(LetterpressBundle::CSS_PROVIDER_TAG, ['priority' => 50 - $index]);
            }
        }
        $builder->setParameter('letterpress.css_frameworks', array_values(array_diff(array_unique($config['css_frameworks']), [LetterpressBundle::TAILWIND])));

        $services->set(EmailRenderer::class)
            ->args([
                '$twig' => service(LetterpressBundle::TWIG_ID),
                '$cssProviders' => tagged_iterator(LetterpressBundle::CSS_PROVIDER_TAG),
                '$minifier' => $config['minify'] ? service('letterpress.minifier') : null,
                '$logger' => service('logger')->nullOnInvalid(),
                // Always: <Html :utm="{...}"> tags the links of an e-mail without the parameters of the configuration
                '$utm' => service('letterpress.utm_tagger'),
                '$cache' => null !== $config['cache']['pool'] ? service(LetterpressBundle::CACHE_ID) : null,
            ])
            ->public();
        if (null !== $config['cache']['pool']) {
            $services->set(LetterpressBundle::CACHE_ID, RenderCache::class)
                ->args([
                    service($config['cache']['pool']),
                    self::cacheVersion($config, $builder),
                    $config['cache']['html'],
                    $config['cache']['css'],
                    $config['cache']['lifetime'],
                ]);
        }
        $services->set('letterpress.utm_tagger', UtmTagger::class)
            ->args([$config['utm']['parameters'], $config['utm']['domains']]);
        $services->set('letterpress.minifier', HtmlMinifier::class);
        $services->alias('letterpress', EmailRenderer::class)->public();

        // The e-mails that are templates alone, wherever they are among the templates, by their syntax; the classes
        // with #[AsEmail] are given by EmailClassPass, their templates are not counted again
        $services->set(LetterpressBundle::TEMPLATE_EMAILS_ID, TemplateEmailFinder::class)
            ->args([service(LetterpressBundle::TWIG_LOADER_ID), $config['anonymous_template_directory'], []]);

        // TemplatedEmail of Symfony Mailer: the ones of the templates of Letterpress are built by it. Without the
        // renderer of TwigBundle (no Mailer, no Twig) the decorator is left out
        if ($config['templated_emails'] && interface_exists(BodyRendererInterface::class) && class_exists(TemplatedEmail::class)) {
            $services->set('letterpress.mime_body_renderer', LetterpressBodyRenderer::class)
                ->decorate('twig.mime_body_renderer', null, 0, ContainerInterface::IGNORE_ON_INVALID_REFERENCE)
                ->args([
                    service('.inner'),
                    service(EmailRenderer::class),
                    service(LetterpressBundle::TWIG_LOADER_ID),
                    service(LetterpressBundle::TEMPLATE_EMAILS_ID),
                    service('twig')->nullOnInvalid(),
                    service('translation.locale_switcher')->nullOnInvalid(),
                ]);
        }
    }

    /**
     * The directories of the templates of the e-mails: the configured ones, or templates of the project, as Symfony
     * has them: an e-mail is anywhere in it, found by its syntax (TemplateEmailFinder).
     *
     * @param array<string, ?string> $paths path => namespace, as configured
     *
     * @return array<string, ?string>
     */
    public static function templatePaths(array $paths, ContainerBuilder $builder): array
    {
        if ([] !== $paths || !$builder->hasParameter('kernel.project_dir')) {
            return $paths;
        }

        return ['%kernel.project_dir%/templates' => null];
    }

    /**
     * In every key of the cache: the configuration, the CSS of the themes and the version of the package, so a
     * changed theme or package is a new key. The CSS files are resources: in dev the container, and so this
     * version, is made again when one changes.
     *
     * @param array<string, mixed> $config
     */
    public static function cacheVersion(array $config, ContainerBuilder $builder): string
    {
        $files = [];
        // The CSS of the themes and the files they import: a changed one is a new key and a new container in dev
        foreach ((array) ($config['themes'] ?? []) as $theme) {
            if (\is_array($theme) && \is_string($theme['css'] ?? null) && '' !== $theme['css'] && is_file($theme['css'])) {
                foreach (ThemeCss::read($theme['css'])['files'] as $file) {
                    $builder->addResource(new FileResource($file));
                    $files[$file] = hash_file('xxh128', $file);
                }
            }
        }
        $package = InstalledVersions::isInstalled(LetterpressBundle::PACKAGE) ? InstalledVersions::getReference(LetterpressBundle::PACKAGE) ?? InstalledVersions::getVersion(LetterpressBundle::PACKAGE) : null;

        // In debug, the code of the package too: installed from a path, its version does not change with its files
        $code = null;
        if ($builder->hasParameter('kernel.debug') && $builder->getParameter('kernel.debug')) {
            $code = 0;
            // This package and letterpress, whose components write the HTML
            $core = \dirname((string) (new \ReflectionClass(BuiltinComponents::class))->getFileName(), 3);
            foreach ([\dirname(__DIR__).'/src', \dirname(__DIR__).'/templates', $core.'/src', $core.'/resources'] as $path) {
                if (is_dir($path)) {
                    $builder->addResource(new DirectoryResource($path));
                    foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS)) as $file) {
                        $code = max($code, $file instanceof \SplFileInfo ? (int) $file->getMTime() : 0);
                    }
                }
            }
        }

        return hash('xxh128', serialize([$config, $files, $package, $code]));
    }
}

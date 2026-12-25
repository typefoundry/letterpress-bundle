<?php

namespace Typefoundry\LetterpressBundle;

use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection\Configuration;
use Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection\EmailClassPass;
use Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection\EmailComponentPass;
use Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection\ServicesLoader;

/**
 * EmailRenderer as a service: a separate Twig environment of e-mails, the components are services
 * with #[AsEmailComponent], the CSS providers are services of CssProviderInterface.
 *
 * What an application needs to send its e-mails, in production too. The preview, the profiler panel and the commands are
 * of typefoundry/letterpress-dev-bundle, for the dev environment.
 *
 *     letterpress:
 *         paths: { '%kernel.project_dir%/templates/emails': ~ }
 *         themes: { shop: { default: true, css: '%kernel.project_dir%/templates/emails/themes/shop.css' } }
 *         twig_extensions: [twig.extension.trans, twig.extension.routing]
 */
final class LetterpressBundle extends AbstractBundle
{
    public const COMPONENT_TAG = 'letterpress.component';
    public const CSS_PROVIDER_TAG = 'letterpress.css_provider';

    /** The built-in CSS framework of css_frameworks */
    public const TAILWIND = 'tailwind';
    public const EMAIL_TAG = 'letterpress.email';

    /** Parameters for the tools over the bundle: the classes with #[AsEmail], the prefixes of the tags */
    public const EMAILS_PARAMETER = 'letterpress.emails';
    public const TAG_PREFIXES_PARAMETER = 'letterpress.tag_prefixes';

    public const TWIG_ID = 'letterpress.twig';
    public const TWIG_LOADER_ID = 'letterpress.twig.loader';
    public const REGISTRY_ID = 'letterpress.component_registry';
    public const COMPONENT_FACTORY_ID = 'letterpress.component_factory';
    public const COMPONENT_CONTEXT_FACTORY_ID = 'letterpress.component_context_factory';
    public const THEME_ID = 'letterpress.theme';
    public const THEMES_ID = 'letterpress.themes';
    /** The e-mails that are templates alone: TemplateEmailFinder */
    public const TEMPLATE_EMAILS_ID = 'letterpress.template_emails';
    public const CACHE_ID = 'letterpress.render_cache';
    public const PACKAGE = 'typefoundry/letterpress-bundle';

    protected string $extensionAlias = 'letterpress';

    public function configure(DefinitionConfigurator $definition): void
    {
        Configuration::define($definition);
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        ServicesLoader::load($config, $container, $builder);
    }

    public function build(ContainerBuilder $container): void
    {
        $container->addCompilerPass(new EmailComponentPass());
        $container->addCompilerPass(new EmailClassPass());
    }
}

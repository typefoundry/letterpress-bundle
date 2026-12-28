<?php

namespace Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\ServiceLocatorTagPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Reference;
use Twig\Loader\FilesystemLoader;
use Typefoundry\Letterpress\Component\BuiltinComponents;
use Typefoundry\Letterpress\Component\ComponentMetadata;
use Typefoundry\Letterpress\Component\ComponentRegistry;
use Typefoundry\Letterpress\Component\PropsMounter;
use Typefoundry\Letterpress\Css\CssFrameworkInterface;
use Typefoundry\Letterpress\Theme\Theme;
use Typefoundry\Letterpress\Theme\ThemeChecker;
use Typefoundry\LetterpressBundle\LetterpressBundle;

/**
 * Services with #[AsEmailComponent] → the component registry and the locator the components are created from.
 * The Twig of e-mails gets the runtime loader of the application, for the runtimes of its extensions.
 */
final class EmailComponentPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        // css_frameworks: the services of the application that are CSS frameworks are CSS providers, after the files
        if ($container->hasParameter('letterpress.css_frameworks')) {
            foreach ((array) $container->getParameter('letterpress.css_frameworks') as $index => $id) {
                $id = (string) $id;
                if (!$container->has($id)) {
                    throw new InvalidConfigurationException(\sprintf('letterpress.css_frameworks: no CSS framework "%s": "tailwind", or the id of a service of %s.', $id, CssFrameworkInterface::class));
                }
                $definition = $container->findDefinition($id);
                $class = $container->getParameterBag()->resolveValue($definition->getClass() ?? $id);
                if (!\is_string($class) || !is_a($class, CssFrameworkInterface::class, true)) {
                    throw new InvalidConfigurationException(\sprintf('letterpress.css_frameworks: the service "%s" is not a %s.', $id, CssFrameworkInterface::class));
                }
                if (!$definition->hasTag(LetterpressBundle::CSS_PROVIDER_TAG)) {
                    $definition->addTag(LetterpressBundle::CSS_PROVIDER_TAG, ['priority' => 40 - (int) $index]);
                }
            }
        }
        if (!$container->hasDefinition(LetterpressBundle::REGISTRY_ID)) {
            return;
        }

        $this->addPathsOfTwig($container);

        $anonymousTemplateDirectory = $container->getDefinition(LetterpressBundle::REGISTRY_ID)->getArgument(1);

        $metadata = [];
        $components = [];
        /** @var array<string, class-string|null> $known name → class, for the check of the themes */
        $known = [];
        foreach ($container->findTaggedServiceIds(LetterpressBundle::COMPONENT_TAG) as $id => $tags) {
            $class = $container->getDefinition($id)->getClass() ?? $id;
            foreach ($tags as $tag) {
                $template = $tag['template'] ?? ComponentRegistry::templateOf($tag['name'], $anonymousTemplateDirectory);
                $metadata[] = new Definition(ComponentMetadata::class, [$tag['name'], $template, $class]);
                $known[(string) $tag['name']] = $class;
            }
            if (!$this->takesData($container, $class)) {
                $components[$class] = new Reference($id);
            }
        }
        $this->checkThemes($container, $known, (string) $anonymousTemplateDirectory);

        $container->getDefinition(LetterpressBundle::REGISTRY_ID)->setArgument(0, $metadata);
        $container->getDefinition(LetterpressBundle::COMPONENT_FACTORY_ID)
            ->setArgument(0, ServiceLocatorTagPass::register($container, $components));

        if ($container->has('twig.runtime_loader')) {
            $container->getDefinition(LetterpressBundle::TWIG_ID)
                ->addMethodCall('addRuntimeLoader', [new Reference('twig.runtime_loader')]);
        }
    }

    /**
     * __construct(public array $items): made of the props of its tag or by the application, not a service.
     */
    private function takesData(ContainerBuilder $container, string $class): bool
    {
        if (!class_exists($class)) {
            return false;
        }
        foreach (PropsMounter::constructorProps($class) as $parameter) {
            $type = $parameter->getType();
            if (!$type instanceof \ReflectionNamedType || $type->isBuiltin() || !$container->has($type->getName())) {
                return true;
            }
        }

        return false;
    }

    /**
     * The template folders of the Twig of the application (twig.paths) and of its bundles (@Shop/email.html.twig), after
     * the ones of "letterpress.paths": an e-mail there was not found and was sent as it is written, <Button> and all.
     */
    private function addPathsOfTwig(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(LetterpressBundle::TWIG_LOADER_ID) || !$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }
        $loader = $container->getDefinition(LetterpressBundle::TWIG_LOADER_ID);
        $key = static fn (array $arguments): string => serialize([
            rtrim((string) $container->getParameterBag()->resolveValue($arguments[0]), '/'),
            $arguments[1] ?? FilesystemLoader::MAIN_NAMESPACE,
        ]);
        $known = [];
        foreach ($loader->getMethodCalls() as [$method, $arguments]) {
            if ('addPath' === $method) {
                $known[$key($arguments)] = true;
            }
        }
        foreach ($container->getDefinition('twig.loader.native_filesystem')->getMethodCalls() as [$method, $arguments]) {
            if ('addPath' === $method && \is_string($arguments[0] ?? null) && !isset($known[$key($arguments)])) {
                $loader->addMethodCall('addPath', $arguments);
            }
        }
    }

    /**
     * The defaults and the variants of the themes name components and props that exist: a typo is said when the
     * container is built, not ignored in every e-mail.
     *
     * @param array<string, class-string|null> $known the components with a class of the application
     */
    private function checkThemes(ContainerBuilder $container, array $known, string $anonymousTemplateDirectory): void
    {
        if (!$container->hasDefinition(LetterpressBundle::THEMES_ID)) {
            return;
        }
        $registry = $container->getDefinition(LetterpressBundle::REGISTRY_ID);
        if ([] !== $registry->getArgument(2)) {
            $known += BuiltinComponents::classes();
        }
        // The components of templates only: components/Badge.html.twig, components/Shop/Card.html.twig → Shop:Card
        foreach ($this->templatePaths($container) as $path) {
            $directory = rtrim($path, '/').'/'.$anonymousTemplateDirectory;
            if (!is_dir($directory)) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file instanceof \SplFileInfo && str_ends_with($file->getFilename(), '.html.twig')) {
                    $name = str_replace('/', ':', substr($file->getPathname(), \strlen($directory) + 1, -\strlen('.html.twig')));
                    $known[$name] ??= null;
                }
            }
        }

        $errors = [];
        foreach ($container->getDefinition(LetterpressBundle::THEMES_ID)->getArgument(0) as $name => $reference) {
            $theme = $container->getDefinition((string) $reference);
            $colors = [...Theme::DEFAULT_COLORS, ...$theme->getArgument(0)];
            foreach (ThemeChecker::componentErrors($theme->getArgument(13), $theme->getArgument(14), $known, $colors) as $error) {
                $errors[] = \sprintf('themes.%s.%s', $name, $error);
            }
        }
        if ([] !== $errors) {
            throw new InvalidConfigurationException(\sprintf("letterpress:\n- %s", implode("\n- ", $errors)));
        }
    }

    /**
     * The directories of the main namespace of the Twig of e-mails: where the components of templates are.
     *
     * @return list<string>
     */
    private function templatePaths(ContainerBuilder $container): array
    {
        if (!$container->hasDefinition('letterpress.twig.loader')) {
            return [];
        }
        $paths = [];
        foreach ($container->getDefinition('letterpress.twig.loader')->getMethodCalls() as [$method, $arguments]) {
            if ('addPath' === $method && FilesystemLoader::MAIN_NAMESPACE === ($arguments[1] ?? FilesystemLoader::MAIN_NAMESPACE) && \is_string($arguments[0] ?? null)) {
                $paths[] = $container->getParameterBag()->resolveValue($arguments[0]);
            }
        }

        return array_values(array_filter($paths, 'is_string'));
    }
}

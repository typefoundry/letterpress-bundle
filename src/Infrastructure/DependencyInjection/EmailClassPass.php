<?php

namespace Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Typefoundry\LetterpressBundle\LetterpressBundle;

/**
 * The classes with #[AsEmail] found by autoconfiguration → the parameter letterpress.emails (the preview and the export
 * of letterpress-dev-bundle read it) and the finder of the e-mails that are templates alone.
 *
 * An e-mail is an object with data made by "new", not a service: its definition, made by the resource loading of
 * the application, is removed (its constructor has data, it could not be autowired anyway).
 */
final class EmailClassPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        $classes = [];
        foreach (array_keys($container->findTaggedServiceIds(LetterpressBundle::EMAIL_TAG)) as $id) {
            $classes[] = $container->getDefinition($id)->getClass() ?? $id;
            $container->removeDefinition($id);
        }
        $classes = array_values(array_unique($classes));
        sort($classes);

        $container->setParameter(LetterpressBundle::EMAILS_PARAMETER, $classes);
        if ($container->hasDefinition(LetterpressBundle::TEMPLATE_EMAILS_ID)) {
            $container->getDefinition(LetterpressBundle::TEMPLATE_EMAILS_ID)->setArgument(2, $classes);
        }
    }
}

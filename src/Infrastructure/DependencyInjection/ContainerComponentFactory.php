<?php

namespace Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection;

use Psr\Container\ContainerInterface;
use Typefoundry\Letterpress\Component\ComponentFactoryInterface;

/**
 * Components are services: their dependencies are injected. They are not shared, so each <…> gets a new one.
 */
final readonly class ContainerComponentFactory implements ComponentFactoryInterface
{
    public function __construct(
        private ContainerInterface $components,
    ) {
    }

    public function create(string $class): object
    {
        if (!$this->components->has($class)) {
            throw new \LogicException(\sprintf('E-mail component "%s" is not a service: register it with autoconfigure, it needs #[AsEmailComponent]', $class));
        }

        return $this->components->get($class);
    }
}

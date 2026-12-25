<?php

namespace Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures;

/**
 * A dependency of the Greeting component.
 */
final class GreetingTexts
{
    public function hello(string $name): string
    {
        return \sprintf('Hello, %s!', $name);
    }
}

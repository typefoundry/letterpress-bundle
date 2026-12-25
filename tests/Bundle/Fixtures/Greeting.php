<?php

namespace Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures;

use Typefoundry\Letterpress\Component\AsEmailComponent;

#[AsEmailComponent(name: 'Greeting', template: 'greeting.html.twig')]
final class Greeting
{
    public string $name = '';

    public function __construct(
        private readonly GreetingTexts $texts,
    ) {
    }

    public function getText(): string
    {
        return $this->texts->hello($this->name);
    }
}

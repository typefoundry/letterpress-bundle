<?php

namespace Typefoundry\LetterpressBundle\Tests\Bundle\Fixtures;

use Typefoundry\Letterpress\Component\AsEmailComponent;

#[AsEmailComponent(template: 'offer.html.twig')]
final readonly class Offer
{
    public function __construct(
        public string $title,
    ) {
    }
}

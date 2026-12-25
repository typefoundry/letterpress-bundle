# Letterpress

[![CI](https://github.com/typefoundry/letterpress-bundle/actions/workflows/ci.yml/badge.svg)](https://github.com/typefoundry/letterpress-bundle/actions/workflows/ci.yml) [![PHPStan level 6](https://img.shields.io/badge/PHPStan-level%206-brightgreen.svg)](phpstan.dist.neon) [![PHP 8.2 | 8.3 | 8.4](https://img.shields.io/badge/PHP-8.2%20%7C%208.3%20%7C%208.4-777BB4.svg?logo=php&logoColor=white)](composer.json) [![Symfony 6.4 | 7 | 8](https://img.shields.io/badge/Symfony-6.4%20%7C%207%20%7C%208-000000.svg?logo=symfony&logoColor=white)](composer.json)

> [!WARNING]
> **An independent open source package. Not affiliated with or endorsed by Symfony SAS or the Twig project.**
> It is not maintained by the Symfony team.

HTML emails for Symfony: the markup is components, the look is CSS.

**[What it does, with examples](https://typefoundry.github.io/letterpress-preview/symfony/)** ·
[Guide](https://typefoundry.github.io/letterpress-twig-docs/)

[![The preview: an email beside its Twig code](https://typefoundry.github.io/letterpress-preview/screenshot.png)](https://typefoundry.github.io/letterpress-preview/symfony/)

```twig
<Html>
    <Head>
        <Style>
            .card { gap: 24px; padding: 32px; background-color: var(--color-surface); border-radius: 12px; }
            @media (max-width: 600px) { .card { padding: 16px !important; } }
        </Style>
    </Head>
    <Body>
        <Container class="card">
            <Heading>Welcome, {{ name }}!</Heading>
            <Text>Your account is ready.</Text>
            <Button :href="url">Open the dashboard</Button>
        </Container>
    </Body>
</Html>
```

```php
#[AsEmail(template: 'emails/welcome.html.twig')]
final readonly class WelcomeEmail
{
    public function __construct(public string $name, public string $url) {}
}

$html = $this->emailRenderer->render(new WelcomeEmail(name: 'Ann', url: $url));
```

- **Works in Outlook and Gmail**: tables, inlined CSS, columns that stack on phones, dark mode, a text version.
- **30 components**, and your own: a template, or a class with `#[AsEmailComponent]`.
- **Themes** are CSS files. Tailwind is optional.
- **Substitutions** of your mail service.
- **Symfony Mailer and Notifier** out of the box.
- **A preview** at `/_email`: phones, dark mode, Can I email. In a package of its own, for dev.

## Installation

```bash
composer require typefoundry/letterpress-bundle              # builds and sends the emails
composer require --dev typefoundry/letterpress-dev-bundle    # optional: the preview, the profiler panel, the commands
```

Without Symfony: `typefoundry/letterpress-twig`. Both are built on the core, `typefoundry/letterpress`.

## Resources

- [Guide](https://typefoundry.github.io/letterpress-twig-docs/): from the installation to sending
- [Components](https://typefoundry.github.io/letterpress-twig-docs/components.html): every tag, and the CSS it reads
- Examples: [without a framework](https://github.com/typefoundry/letterpress-twig/tree/main/examples), [Symfony](https://github.com/typefoundry/letterpress-twig-docs/tree/main/examples/symfony)
- [Changelog](CHANGELOG.md)

## Third-party data

`data/caniemail.json` is built from [Can I email](https://www.caniemail.com) (MIT, © 2019 Rémi Parmentier), see
`data/caniemail.LICENSE`. `php bin/update-caniemail.php` updates it.

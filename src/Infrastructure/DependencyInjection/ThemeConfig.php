<?php

namespace Typefoundry\LetterpressBundle\Infrastructure\DependencyInjection;

use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Typefoundry\Letterpress\Component\UnknownComponentException;
use Typefoundry\Letterpress\Theme\Theme;
use Typefoundry\Letterpress\Theme\ThemeChecker;
use Typefoundry\Letterpress\Theme\ThemeCss;

/**
 * The themes of the configuration as the arguments of Theme: the default one, the ones that extend it, their CSS.
 *
 * @internal
 */
final class ThemeConfig
{
    /**
     * @param array<string, mixed> $theme the options of a theme
     *
     * @return list<mixed> the arguments of Theme
     */
    public static function themeArguments(array $theme): array
    {
        return [
            $theme['colors'],
            $theme['font_family'],
            $theme['font_size'],
            $theme['line_height'],
            $theme['container_width'],
            $theme['mobile_breakpoint'],
            $theme['radius'],
            $theme['button_padding'],
            $theme['dark_colors'],
            $theme['heading_font_family'],
            array_map(
                static fn (array $heading): array => array_filter([
                    'size' => $heading['size'] ?? null,
                    'lineHeight' => $heading['line_height'] ?? null,
                    'weight' => $heading['weight'] ?? null,
                    'mobileSize' => $heading['mobile_size'] ?? null,
                    'mobileLineHeight' => $heading['mobile_line_height'] ?? null,
                ], static fn (mixed $value): bool => null !== $value),
                $theme['headings'],
            ),
            $theme['spacing'],
            array_map(static fn (array $font): array => array_filter($font, static fn (mixed $value): bool => null !== $value), $theme['fonts']),
            $theme['components'],
            $theme['variants'],
            (string) $theme['tailwind_css'],
            (string) ($theme['stylesheet'] ?? ''),
            (string) ($theme['color_scheme'] ?? Theme::COLOR_SCHEME_LIGHT_DARK),
        ];
    }

    /**
     * The options of a theme with the ones of its CSS (css: themes/shop.css) under them: the colors, the fonts and
     * the sizes of its @theme, its Tailwind, the stylesheet of its e-mails.
     *
     * @param array<string, mixed> $theme
     *
     * @return array<string, mixed>
     */
    public static function withCss(array $theme): array
    {
        if (null === ($theme['css'] ?? null) || '' === $theme['css']) {
            return $theme;
        }
        try {
            $css = ThemeCss::read((string) $theme['css']);
        } catch (\InvalidArgumentException $exception) {
            throw new InvalidConfigurationException(\sprintf('letterpress.themes: %s.', $exception->getMessage()), 0, $exception);
        }
        foreach ($css['options'] as $option => $value) {
            $given = $theme[$option] ?? null;
            $theme[$option] = \is_array($value) && \is_array($given) && [] !== $given && !array_is_list($value)
                ? array_replace_recursive($value, $given)
                : (null === $given || [] === $given ? $value : $given);
        }
        $theme['tailwind_css'] = trim($css['tailwind']."\n".($theme['tailwind_css'] ?? '')) ?: null;
        $theme['stylesheet'] = '' !== $css['stylesheet'] ? $css['stylesheet'] : null;

        return $theme;
    }

    /**
     * Each theme over the one it extends: "extends", or the default theme; the default one over the defaults of
     * Theme. The mistakes of the colors are said here, when the container is built, not in an e-mail.
     *
     * @param array<string, array<string, mixed>> $config the themes as configured
     *
     * @return array<string, array<string, mixed>> the options of each theme, the default one first
     */
    public static function resolveThemes(array $config, string $default): array
    {
        if (null !== ($config[$default]['extends'] ?? null)) {
            throw new InvalidConfigurationException(\sprintf('letterpress.themes.%s: the default theme extends no theme, the others extend it.', $default));
        }

        $resolved = [];
        $resolve = static function (string $name, array $path) use (&$resolve, &$resolved, $config, $default): array {
            if (isset($resolved[$name])) {
                return $resolved[$name];
            }
            if (\in_array($name, $path, true)) {
                throw new InvalidConfigurationException(\sprintf('letterpress.themes: the themes extend each other: %s.', implode(' → ', [...$path, $name])));
            }
            $theme = self::withCss($config[$name] ?? []);
            $parent = $theme['extends'] ?? null;
            if (null !== $parent && !isset($config[$parent])) {
                $suggestions = UnknownComponentException::suggest((string) $parent, array_map('strval', array_keys($config)));
                throw new InvalidConfigurationException(\sprintf('letterpress.themes.%s.extends: no theme "%s"%s; the themes: "%s".', $name, $parent, [] !== $suggestions ? ' (did you mean "'.$suggestions[0].'"?)' : '', implode('", "', array_keys($config))));
            }
            $base = $name === $default ? self::themeDefaults() : $resolve($parent ?? $default, [...$path, $name]);

            return $resolved[$name] = self::mergeTheme($base, $theme);
        };

        $themes = [$default => $resolve($default, [])];
        foreach (array_keys($config) as $name) {
            $themes[(string) $name] ??= $resolve((string) $name, []);
        }

        foreach ($themes as $name => $theme) {
            $errors = ThemeChecker::optionErrors([...Theme::DEFAULT_COLORS, ...$theme['colors']], $theme['dark_colors'], $config[$name]['headings'] ?? []);
            if ([] !== $errors) {
                throw new InvalidConfigurationException(\sprintf("letterpress.themes.%s:\n- %s", $name, implode("\n- ", $errors)));
            }
        }

        return $themes;
    }

    /**
     * The options of a theme with the defaults of Theme.
     *
     * @return array<string, mixed>
     */
    public static function themeDefaults(): array
    {
        $theme = new Theme();

        return [
            'colors' => [],
            'font_family' => $theme->fontFamily,
            'font_size' => $theme->fontSize,
            'line_height' => $theme->lineHeight,
            'container_width' => $theme->containerWidth,
            'mobile_breakpoint' => $theme->mobileBreakpoint,
            'radius' => $theme->radius,
            'button_padding' => $theme->buttonPadding,
            'dark_colors' => [],
            'heading_font_family' => null,
            'headings' => [],
            'spacing' => [],
            'fonts' => [],
            'components' => [],
            'variants' => [],
            'tailwind_css' => '',
            'stylesheet' => '',
            'color_scheme' => $theme->colorScheme,
        ];
    }

    /**
     * A theme over the default one: the maps (colors, spacing, components...) are merged, the classes of its CSS
     * added after the ones of the theme it extends, the other options replaced when given.
     *
     * @param array<string, mixed> $base
     * @param array<string, mixed> $theme
     *
     * @return array<string, mixed>
     */
    public static function mergeTheme(array $base, array $theme): array
    {
        foreach ($theme as $option => $value) {
            if ('default' === $option || 'extends' === $option || null === $value || [] === $value) {
                continue;
            }
            $base[$option] = match (true) {
                \in_array($option, ['colors', 'dark_colors', 'headings', 'spacing', 'components', 'variants'], true) => array_replace_recursive($base[$option], $value),
                // The rules of the CSS of the theme replace the ones of the same selector of the theme it extends, the
                // others stay: .sheet of shop.css in promo, .Button of promo.css instead of the one of shop.css
                'stylesheet' === $option && '' === (string) $value => $base[$option],
                'stylesheet' === $option && '' !== (string) ($base[$option] ?? '') => ThemeCss::extend((string) $base[$option], (string) $value),
                default => $value,
            };
        }

        return $base;
    }
}

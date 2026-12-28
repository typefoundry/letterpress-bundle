# CHANGELOG

## 1.1.2

-   A component with its data in the constructor, `__construct(public array $items)`, is no service: the container was not
    compiled with it

## 1.1.1

-   The e-mails in the template folders of Twig, `twig.paths` and the ones of the bundles (`@Shop/welcome.html.twig`), are
    built without `letterpress.paths`: they were sent as they are written, with `<Button>` in the HTML

## 1.1.0

-   Symfony 8

## 1.0.0

-   **BC break**: the development tools are a package of their own, `typefoundry/letterpress-dev-bundle`: the preview, the
    profiler panel, `letterpress:export`, `letterpress:lint` and `letterpress:web-types`. This bundle builds and sends the
    emails, and no longer needs `symfony/console`, `symfony/routing` and `symfony/http-foundation`. To keep the tools:
    1. `composer require --dev typefoundry/letterpress-dev-bundle`, enabled for `dev` and `test`;
    2. the routes: `@LetterpressBundle/config/routes/preview.php` is `@LetterpressDevBundle/config/routes/preview.php`;
    3. `letterpress.preview` is `letterpress_dev` (`emails`, `locales`, `inbox_clients`), under `when@dev`;
       `letterpress.compatibility.clients` is `letterpress_dev.compatibility_clients`; `preview.enabled` is removed, the
       bundle is on where it is enabled
-   `symfony/twig-bundle` is a requirement: `twig_extensions` are its services, and in production, without the profiler that
    brought it, the application did not start
-   The documentation and the examples for Symfony are in a repository of their own, `letterpress-twig-docs`, as Markdown and as
    a site; `/_email/docs` is removed
-   `bin/console letterpress:lint templates/emails`: `lint:twig` with the Twig of the emails. It knows `{% props %}` and finds
    a component that is not closed; leave the emails out of `lint:twig` with `--excludes=emails`
-   The panel of the preview shows what there is to do: **Checks** is one list, the errors first, the hints folded;
    **Clients** (Compatibility before) has the features to look at only, without the ones Letterpress writes with a
    fallback; **Info** (Rendering before) starts with the subject, the size and the template, the build time
    is folded, without the built-in components
-   **BC break**: the Delivery tab of the preview (the check of the links and the spam score) is removed, with
    `spam_check` of the configuration, `LinkChecker`, `PostmarkSpamChecker`, `SpamdSpamChecker` and `Inspection\Spam`:
    delete `spam_check` from `config/packages/letterpress.yaml`
-   The small texts of an email are one hint, not one for each size; a prop of the look on a tag has a shorter hint
-   The index of the preview is lighter: a card is loaded when it is near the screen, with the images it shows only; an
    email that has not changed is taken from the cache of the browser
-   The examples of the documentation have two tabs of code: Twig (`<twig:Button>`) and JSX (`<Button>`)
-   The documentation is rewritten, shorter: the CSS of the boxes, the dark mode and Tailwind are described once, in
    `doc/components.md`; the theme, the components of the application and the substitutions in `doc/index.md`. The theme,
    the syntax and the UTM parameters of an email are documented where they are, on `<Html>`
-   The documentation writes the gaps, the widths and the heights in CSS, as the engine reads them: no `gap`, `span`,
    `width` or `mobile:…` on the tags of the examples
-   **BC break**: `<Row inline>` (with `nowrap`) is removed: a row is of columns. Links and badges are words of a
    `<Text>`, buttons and icons `<Column>`s with a `width` in px, `nostack` to keep them in a line on phones. The old
    props are a warning
-   **BC break**: the columns of a `<Row>` are of the same height by default, the cells of a table; `noequal` is the
    layout before: blocks that stack without `@media` too, each as tall as its content. A row with a column that has
    a width of its own on phones is laid out so by itself (`equal` ignored that width)
-   `<Row divider>` draws the line without a `gap` too, and with `reverse` between the columns, not on the outer edge
-   `<Row nostack>` with columns in px narrower than the row: the empty space around them is what they leave, it no
    longer pushes the row out of a phone; the `width` of the class of a row works in every layout
-   **BC break**: `<Table stack>` is `<Table cards>` (the class `lp-table-stack` is `lp-table-cards`): `stack` of a
    `<Row>` puts its columns one under another, a table makes a card of each row. The old name is a warning
-   The hints and the web-types of the IDE name a flag that is on by default as it is written: `nostack`, `noequal`,
    `nolines`
-   `gap` and `mobile:gap` of `Body`, `Container`, `Section`, `Column` and `Background` (or `gap` of their class,
    `gap-4` of Tailwind): a gap between the components right inside the box, a cell of a fixed height Outlook keeps;
    a `<Text>` or an `<Hr>` there has no margins of its own. `MobileOnly`, `DarkOnly`… are transparent to it
-   `height` and `mobile:height` of a `<Section>`: an empty `<Section height="lg" />` is a cell of that height, the
    least height of a section with content
-   **BC break**: `<Spacer>` is removed: the space between blocks is the `gap` of the box around, a space of its own
    an empty `<Section height="…" />`
-   **BC break**: `<Heading level="2">` is `<Heading h2>`: the level is a flag, `h1` (the default) to `h6`; `level`
    stays for a level computed in Twig, `:level="depth + 1"`
-   **BC break**: `<A>` is `<Anchor>`
-   **BC break**: `<Grid>` is a `<Row>`: a row whose columns have `span`, `offset` or `mobile:span` (or the row
    `mobile:span`, `divider`, `row-gap`) is a grid of 12 units; `<Row grid>` for columns the template does not show.
    `Grid:` defaults of a theme are `Row:`
-   **BC break**: `<Inline>` and `<Item>` are removed: see `<Row inline>` above
-   **BC break**: `<CodeInline>` and `<CodeBlock>` are `<Code>`: in a line, or a block with a `language`, a `code`, the
    `block` flag or a line break in its content (the common indentation of the content is removed)
-   **BC break**: the look of a built-in component is CSS only: its tag has no `padding`, `background`, `color`,
    `border`, `radius`, `align` … (they are HTML attributes as any unknown one); `style="…"` is dropped with a
    warning; `<Table>` `padding`, `head-background`, `head-color` are the CSS of the theme, a class of the table
    changes them
-   **BC break**: there is no list component: `<ul>`, `<ol>`, `<li>` are plain HTML; a list is a `<Row nostack>` per
    point
-   The preview has no theme picker
-   A removed tag stops the rendering with what to write instead: `Unknown e-mail component <Grid>… It is written
    <Row>…`
-   `stack="false"`, `fluid="true"`: a true/false prop is written as in HTML, without a warning; `no` before the name of
    a true/false prop is false: `<Row nostack>`, `<Table nolines>`, `<Card noborder>` of a template
-   A prop is written with a hyphen too: `row-gap="16"` is `rowGap`
-   `{{ content }}` and `{{ slots.footer }}` in the template of a component, rendered where they are printed (the
    width of the box around them too), inside other components as well; `{% if content is not empty %}`. The tag gives
    a slot with `<Slot name="footer">`, which `<twig:block name="footer">` still is
-   The columns of a `<Row>` made by `{% for %}` or under `{% if %}` are counted when the row is rendered: no
    `columns="3"` to give
-   `valign` of a `<Row>`: of all its columns, the `valign` of a column wins
-   `<Text size="sm">`: the sizes of the text of the theme, `xs`, `sm`, `lg`, `xl` and any `--text-<name>` of its
    `@theme` with its `--line-height`, `--font-weight`, `--letter-spacing`, `--text-transform` and `--mobile`
-   `<Background height="6" />` without content is a stripe of its image of that height
-   **BC break**: a rule of the CSS of a theme replaces the rule of the same selector (in the same `@media`) of the
    theme it extends, instead of adding its declarations to it: a theme gives the whole look of the classes it
    gives, nothing of the parent leaks into them (`.sheet { border-radius: 0 }` no longer keeps the border of the
    parent's `.sheet`)
-   `color_scheme` of a theme (`light dark` or `light only`), or `--color-scheme` of its CSS: with `light only` the
    Gmail apps no longer recolor the e-mails of the theme
-   **BC break**: `letterpress.css_files` is removed. The CSS of all the e-mails is the `css:` file of the theme (with
    `@import` for more files), the CSS of one e-mail a `<Style href="…">` of its `<Head>`
-   A rule of the name of a component as a class, `.Button { border-radius: 999px; }` (`.hero .Button` inside a box
    with the class `hero`), is the look of every one of them, under the variants, the classes and the props of a tag;
    Outlook gets it too (the VML of a bulletproof button). The look goes into the CSS of the theme, `components:` keeps
    the props CSS has not (`bulletproof`)
-   The classes of the CSS of a theme are added after the ones of the theme it extends, instead of replacing them:
    `.Button` of promo.css over the one of shop.css, `.sheet` of shop.css kept in promo
-   `<Grid equal>`, `<Row equal>`: the columns of a line of the same height, their box on the cells of a table for each
    line, the gaps empty cells, `rowGap` a table between the lines, `divider` in the middle of the gap; in every mail
    client, Outlook included; on phones each column is 100% (`@media`), side by side in the clients without it
-   A `<Button>` without an `align` of its own is placed as the content of the box around it: in the middle of a
    section, a column or a background with `text-align: center`, as a text is
-   `mobile:height` of a `<Background>` is the height of its cell only (`lp-mbh-*`): the cells inside, a button, a
    spacer, kept their heights and the text got a line height of the block before
-   A code (`<CodeInline>`, `<CodeBlock>`) with a background of its own (a class of the CSS, a `style`, Tailwind)
    keeps it in the dark mode; the dark background of the theme is for the code without one
-   The popovers of the preview (Send, the menus of the toolbar, the tabs not shown) are not closed by a press inside
    them let go outside, a text selected in a field: only by a click outside
-   The full inversion of the preview (the classic Outlook for Windows, Gmail iOS) changes the colors one by one, as the
    partial one, instead of `filter: invert()` on the page: the hue is kept, the images are not touched, the borders are
    turned over too. Both keep the text readable on its new background (contrast 4.5:1), as the mail clients do
-   The preview fills simple and Mailchimp and the helpers of Handlebars by `templates/Preview/_fill.js`,
    tested with `composer test-js` (`node --test`)
-   The check of the images (Links): a dark PNG on a transparent background, gone in the dark mode of the mail
    clients (`PngTransparency`, without GD)
-   The JSON editor of the substitutions: Tab, Enter and Reset go into its history, Ctrl+Z takes them back; Reset and
    "Show as received" are in its bar, always in sight. The thumbnails of the index are light or dark with the preview,
    not with the system
-   The checks take the substitutions of Mailchimp in a link or an image (`*|UNSUB|*`)
    for what they are, not for a relative URL
-   More checks of an e-mail: a block of the substitutions not closed (`{{#if}}`, `{% for %}`, `#if`, `*|IF:|*`), a substitution in an e-mail of `none`, a `<style>` over 16 KB (Gmail drops it), a
    background image without a color, an image wider than 640 px, `Lorem ipsum` / `TODO` in the text. The preview
    compares the substitutions of the e-mail with `previewSubstitutions()` (`ContentLinter`): a name printed without a
    value, a value not used (a typo of a name); and checks the subject (empty, longer than a phone shows, a substitution
    of `none`, a block not closed) and the dark mode of the theme
-   More checks of the CSS: a negative margin, a gradient without a background-color, `:has()`, `@keyframes`, an SVG
    image (`.svg`, `data:image/svg+xml`) and a web font without a fallback are warnings; `box-shadow` / `text-shadow`,
    a color with transparency in `style=""` (`rgba()`, `#rrggbbaa`) and `:hover` / `:focus` are hints: fine as a
    decoration, not shown by Outlook and Gmail
-   Three more template engines of the mail services: `TemplateSyntax::HANDLEBARS` (the templates of Amazon SES,
    Mandrill), `MUSTACHE` (Postmark) and `MAILCHIMP` (the merge tags `*|FNAME|*`, `*|IF:|*`). Their constructions go
    through the inlining of the CSS intact (the sections between table rows too), `<Substitution>` writes them (with the
    default for Handlebars and Mustache; Mailchimp has none), `email_unsubscribe_url()` gives
    `{{amazonSESUnsubscribeUrl}}`, `{{{ pm:unsubscribe }}}` or `*|UNSUB|*`, the data is escaped for them (`*` too). The
    check "No unsubscribe link" knows the links of these services. The preview fills them "As received": handlebars.js
    4.7.8 (with the common helpers: `equals`, `insert`…) and mustache.js 4.2.0 are in the package, Mailchimp is filled by
    the preview
-   Outlook for Windows (Word): `table, td { mso-table-lspace: 0pt; mso-table-rspace: 0pt; }` in `<head>`, in
    `<!--[if mso]>`, against the gaps around the tables; `mso-line-height-rule: exactly` before each `line-height` in
    px of `style=""`, so the lines are not higher than given (as MJML and Maizzle). About 1.5 KB more in an e-mail
-   `style="…"` is always in double quotes, a font in it in single ones (`font-family: 'Courier New'`): the inliner
    wrote `style='font-family: "Courier New"'`, and the new Outlook dropped the dark mode of such a tag
-   The rules of `css_files` and of `<Style>` whose colors are tokens (`.track { color: var(--color-heading) }`)
    get their dark mode in `<head>` (`Theme::darkCssOf()`): a text, a background, a border of a class of the
    application switches with the theme, not only the boxes. The preview, by the Litmus chart: Apple Mail shows the
    dark mode of the e-mail (`prefers-color-scheme`); Outlook.com, the new Outlook, the Outlook apps and Gmail Android
    are the partial inversion (light backgrounds only); the classic Outlook for Windows and Gmail iOS the full one
-   No space between two conditional comments of Outlook in the built HTML: the inline-block columns of a row
    (`</div><!--[if mso]></td><![endif]--> <!--[if mso]><td>…`) no longer wrap where `font-size: 0` is lost
-   The class names with `:`, `/`, `!`, `[…]`… are renamed in the HTML and in `<style>` (`Css\SafeClassNames`, as
    `safeClassNames` of Maizzle): `mobile:mt-0` → `mobile-mt-0`, `mobile:!block` → `mobile-i-block`, `w-1/2` →
    `w-1-2`, `text-[#484848]` → `text-_484848`. Gmail drops a rule whose selector has an escaped character
    (`.mobile\:mt-0`), so the `mobile:` classes of Tailwind did nothing there. `[class*="dark:border-"]` follows the
    names. A stylesheet or a test that looks for the old names in the built HTML is to be changed
-   `rem` of the stylesheets and of `<style>` is `px` (16px) in the built e-mail, the rules of `@media` too (as the
    `pixelBasedPreset` of React Email): Outlook and some webmails do not know `rem`. A `style="…"` written in the
    template is left as it is, the linter tells about it
-   `<Row :stack="false">` and `<Grid :stack="false">`: a plain table, a cell a column in `%`, instead of inline-block
    columns and a table for Outlook alone; the same in every mail client, the e-mail is smaller. The rest of a row
    narrower than its columns is an empty cell, by `align`
-   `class="{{ cond ? 'x' : null }}"` on a component keeps its own classes (`lp-row`…): a `null` or `false` class or
    style no longer replaces the ones of the component
-   The test send of the preview says when the mailer of the application sends nowhere (`MAILER_DSN=null://null`,
    the default of a new application) instead of reporting it as sent
-   The classes of the components start with `lp-`, not `ee-` (see `typefoundry/letterpress-twig`): change
    `.ee-text`, `.ee-button`… in the CSS of the themes and of `css_files`
-   The `brand` option of a theme is removed (`email_theme.brand('logo')` with it): the sender is a component of the
    application (`<Header />`) with a Twig global of yours
-   PHP 8.2+ (was 8.3+); the tests run on PHPUnit 11 or 12, PHPStan checks the code for PHP 8.2
-   Symfony Mailer: a `TemplatedEmail` whose HTML template is an e-mail of Letterpress is built by it (the bundle
    decorates `twig.mime_body_renderer`; `templated_emails: false` turns it off), with Messenger too. The Notifier:
    `Mailer\NotificationEmail` (the `NotificationEmail` of Symfony in a template of Letterpress, without Inky, the CSS
    inliner and the Markdown extension of Twig) and the trait `Mailer\LetterpressEmailNotification`
-   The documentation is served by `Infrastructure\Preview\DocsController` (its routes and constants:
    `DocsController::ROUTE_DOCS`…), out of `EmailPreviewController`. The configuration tree, the themes and the
    services of the bundle are `Infrastructure\DependencyInjection\Configuration`, `ThemeConfig`, `ServicesLoader`
-   The documentation has a page for each component (`doc/components/<Name>.md`, `/_email/docs/components/<Name>`):
    what it is for, live examples written with classes and CSS, its props, what the mail clients do with it. The
    sidebar lists the components by group. A `<Style>` of an example goes into its `<Head>`. Each example is rendered
    by the tests, without a warning
-   `<Link>` is `<A>`, `<Col>` is `<Column span="...">` in `<Grid>` (see `typefoundry/letterpress-twig`): the IDE no
    longer takes `</Link>` and `</Col>` for closing tags that match nothing
-   `letterpress:web-types --ide-project=<name>`: the class and the template in the description of a component open in
    the IDE; by default the name of `.idea/.name` or of the directory of the project, `""` for no links
-   The Twig of Letterpress is `typefoundry/letterpress-twig`, a package of its own, without Symfony; the namespace
    `Typefoundry\LetterpressBundle\Twig\` is `Typefoundry\Letterpress\Twig\`. The bundle requires it
-   `css_frameworks: [tailwind]` instead of `tailwind: { enabled: true }`: Tailwind is a CSS framework of the e-mails
    (`CssFrameworkInterface`), another one is the id of a service of it; its `css` option is the CSS of the theme now
-   The e-mails are among the templates of the project, anywhere, known by their syntax (`TemplateEmailFinder`): a
    template that starts with `<Html>` or with a component that renders it. `paths` is not needed; a template without
    a class is an e-mail of the preview and of the export, with its data in `<name>.preview.json` (`TemplateEmail`).
    `anonymous_template_directory` is `emails/components` by default, not the `components/` of Symfony UX
-   `<Button bulletproof>`: Outlook for Windows gets the button as VML (`v:roundrect`), rounded, bordered and clickable
    as a whole; its link gets the UTM parameters too
-   A theme as CSS: `css:` of a theme, `ThemeCss::theme()`. The colors, the dark colors, the fonts and the sizes as
    the `@theme` of Tailwind 4, `@font-face`, `@utility`, and the classes of the e-mails of the theme (`.sheet`), which
    replace most variants. `var(--color-x)` in the classes is the token `x`, so the box switches in the dark mode
-   `<Style href="css/welcome.css" />` inside `<Head>`: the stylesheets of one e-mail, in its template; inlined, their
    classes the props of the boxes, as `css_files` of all the e-mails; the cache of the built e-mails is keyed by them.
    `<Style>…</Style>` is the CSS itself
-   `<Meta name="…" content="…" />`: a `<meta>` of your own inside `<Head>`
-   `<Head>` without `title` has the subject of the e-mail as its `<title>`
-   `<Html>` without `<Head>` adds the `<head>` itself (`<Html title="…">` or the subject): `<Head>` is written for
    `<Style>`, `<Meta>`, `<Font>`
-   `email_unsubscribe_url()` and `email_substitution()` stay substitutions in a prop: `<Link :href="email_unsubscribe_url()">`
    gave `href="%7B%7BUnsubscribeUrl%7D%7D"`
-   The folder of an e-mail in the preview and the export is the one of its template; `#[AsEmail(directory:)]` is
    needed only for another one (`AsEmail::folder()`)
-   Your own classes on a box are its props: `.step-card { padding: 12px 16px; background-color: #eef2ff; }` of
    `css_files` counts in the widths of the columns, gets `bgcolor` for Outlook, its `@media` rules become the
    `mobile:` and `dark:` props (`CssClassProps`). The selectors of classes (`.list .card`, `.list > .card`,
    `td.card`) apply by their specificity; rem, em, % of a padding and calc() are counted in px
-   `radius` takes the corners, `radius="16 16 0 0"`
-   The Tailwind classes of a box are its props by the CSS Tailwind makes of them, with the `@theme` of the theme:
    `p-md`, an `@utility`, the palette (`bg-indigo-500`), the arbitrary values (`p-[1.5rem]`, `rounded-t-xl`,
    `border-[6px]`, `rgb()` as hex), not by the names of the classes
-   **Breaking: a new prop system** (`Typefoundry\Letterpress\Component\PropsResolver`), without the former spellings:
    -   components are written without a prefix, as in JSX: `<Button>`, `<Section>` (`<twig:Button>` still works);
    -   the boxes (`Body`, `Container`, `Section`, `Column`, `Grid`, `Col`, `Hero`, `Background`, `Button`) share one
        set of props: `padding`, `background`, `color` (of the text, inherited by `Text` and `Heading`), `border`,
        `radius`, `align`, `valign`; their `class` and `style` go on the visible cell (`Rendering\Box`);
    -   `mobile:` and `dark:` props, as in Tailwind: `mobile:padding`, `mobile:width`, `mobile:columns`,
        `mobile:span`, `mobile:height`, `mobile:align`, `dark:background`, `dark:color`, `dark:border`, `dark:src`;
        the camelCase spellings (`mobilePadding="..."`) are a warning;
    -   the Tailwind classes of a box that are props (`p-8`, `mobile:p-4`, `bg-surface`, `text-muted`, `text-center`,
        `rounded-xl`, `border`, `dark:bg-…`) become those props, so they work in Outlook; a tag prop wins over a
        class, with a warning;
    -   `Text` and `Heading` get `color`, `dark:color`, `align`, `mobile:align`; `Link` gets `color`, `dark:color`;
    -   variants are attributes without a value (`<Button outline big>`), for every component; `'*'` variants and
        defaults apply to every component that has the prop; `defaults="Button: big; Text: muted"` (or
        `:defaults="{...}"`) gives defaults to the components inside;
    -   removed: `cellClass` (use `class`), `cellStyle` (use `style`), `fullWidth` (use `width="full"`), `justify` of
        `<Grid>` (use `align`), `Theme::propsOf()` and `Theme::variantsOf()` (use `PropsResolver::resolve()`);
        `color` of `<Background>` is the text color now, the color under the image is `background`
-   Removed: the blocks (`<twig:Hero:Centered>`, `<twig:Footer:Social>`… and `Typefoundry\Letterpress\Components\Frameworks\Blocks`),
    their templates, doc/blocks.md and the Blocks gallery of the preview. Build the sections of your e-mails from the
    built-in components, or as your own components
-   Built-in components: `<twig:Grid>` and `<twig:Col>` (a grid of 12 columns that wraps), `<twig:List>` and `<twig:ListItem>` (a list in a table), `<twig:Table>` (a data table,
    cards on phones with `stack`), `<twig:Background>` (a background image under any content, VML for Outlook),
    `<twig:Inline>` and `<twig:InlineItem>` (items in a line with a gap), `<twig:Raw>` (HTML kept byte for byte),
    `<twig:Hidden>` (hidden in every mail client and in the text version)
-   The preview shows the Twig template of the e-mail, highlighted: the Twig view (5)
-   `letterpress:web-types`: no more malformed UTF-8 when a description has a character with the byte 0x85

## Before 1.0.0

-   Initial release: the library and its Symfony bundle in one package,
    as `typefoundry/letterpress-bundle`
-   The built-in components are classes: `Typefoundry\Letterpress\Components\Main\Button`... Their public
    properties are their props, their templates are in `templates/components/`
-   `<twig:...>` is the default tag prefix of the components (`<mail:...>` and others via `tag_prefixes`)
-   `#[AsEmailComponent]` without arguments: the name of the class, the template `components/<Name>.html.twig`
-   Themes: `letterpress.themes`, one of them with `default: true`; `#[AsEmail(theme: '...')]`
-   Render profile of each e-mail: the time of each step and of each component (`RenderedEmail::$profile`)
-   Preview of the e-mails in the look of the Symfony Profiler, the e-mails on the Web Debug Toolbar
-   `letterpress:web-types`: the components for PhpStorm
-   `#[AsEmail(directory: 'Orders/Payments')]`: the folder of an e-mail in the preview
-   Blocks: 68 ready-made sections in 19 categories, `<twig:Hero:Centered>`, `<twig:Commerce:LineItems>`…, classes in
    `Typefoundry\LetterpressBundle\Blocks`, documented with live examples in doc/blocks.md
-   `cellStyle` of `<twig:Section>` and `<twig:Column>`, the `email_tint()` Twig function
-   `EmailRenderer::renderString()`: an email from the source of a template
-   Compatibility tab of the preview: the features of an e-mail checked against Can I email (`CompatibilityChecker`),
    `compatibility.clients`
-   Spam tab of the preview: the SpamAssassin score of an e-mail, by Postmark SpamCheck or `spamd` (`spam_check`)
-   `letterpress:export`: the e-mails as static HTML and text files
-   `<twig:CodeBlock language="php" palette="dark">`: highlighted code; `Highlight\CodeHighlighter`
-   Checks: `@import`, which the inliner drops without a word, is reported from the template and the CSS of the
    engine; `<twig:Button>` and `<twig:Link>` without `href`, `<twig:Img>` without `src` warn instead of failing the
    render; an e-mail without `<html>` gets the hint about the preview text too
-   `UnknownComponentException`: `<twig:Buton>` is said to be unknown, with "Did you mean <twig:Button>?"
-   The preview shows an error of a render with the line of the template, the hints, a stack trace with the lines of
    the templates (the frames of the vendors folded) and links to the IDE (`framework.ide`)
-   Tailwind: the logical properties of Tailwind 4 (`padding-inline` of `px-4`...) are written as the physical ones,
    which Gmail, Outlook and Yahoo support
-   `EmailPreviewInterface` (`previewProps()`) and `EmailScenariosInterface` (`previewScenarios()`): the sample data
    of an e-mail class and its edge cases, with a scenario switch in the preview and `export --scenarios`
-   Inbox view of the preview: the sender, the subject and the preview text in the inbox of Gmail and Apple Mail,
    on the web and on a phone
-   Accessibility tab of the preview (`AccessibilityChecker`): contrast, `lang`, `alt`, link texts, headings,
    layout tables, small text
-   Links tab of the preview (`LinkChecker`): broken links and images, `http://`, redirects, heavy and blurry images
-   Inbox view: Mail.ru, Outlook on the web and on phones, Apple Mail on the Mac besides Gmail, Yandex and iPhone;
    `preview.inbox_clients` chooses them and their order
-   Dark mode switch of the preview: how Apple Mail, Outlook and Gmail repaint an e-mail
-   Language switch of the preview: the e-mail in each of `framework.enabled_locales`; `getSubject()` may take the
    translator
-   UTM parameters of the links: `utm` of the configuration, `#[AsEmail(utm: [...])]`, `UtmTagger`
-   As received in the preview: an e-mail of `simple`, Liquid or Velocity filled with the substitutions of a
    recipient (`EmailSubstitutionsInterface`, `previewSubstitutions()`), changed in the Substitutions tab; liquidjs
    and velocityjs in `assets/preview`
-   Cache of what is built after Twig, in a pool of the application (`cache.pool`, `RenderCache`,
    `EmailRendererBuilder::setCache()`): the built e-mails by the output of Twig (`html: substitutions | all | none`)
    and the CSS of Tailwind by the classes
-   Themes: `extends` (a theme over any other one, chains), `brand` (the name, the logo, the address of the sender,
    `email_theme.brand()`); the mistakes of a theme are errors when the container is built (colors that are not
    hex, a typo of a component, a prop or a token in `components` and `variants`, with "Did you mean"); a color
    prop that is neither a token nor a color warns in the e-mail; the contrast of the pairs of tokens is checked in
    the Accessibility tab (`ThemeChecker`)
-   `tailwind_css` of a theme: Tailwind for the e-mails of that theme only (a font scale, `@utility`)
-   Fixed: the body of a component saw the variables of the component over the ones of its template:
    `{% for row in rows %}<twig:Column>{{ row.x }}` read the "row" of `<twig:Column>`, a `width` or a `background`
    of the template the props of the same name (`OuterScopeNode`)
-   Fixed: the spacing of the theme hid utilities of Tailwind of the same name: `leading-none` was `line-height: 0`,
    `max-w-sm` 8px instead of 384px
-   Fixed: a `letter-spacing` around a `<twig:Row>` pushed its last column under the others
-   The cache of the e-mails changes with the code of the package in debug: installed from a path, its version does not
    change with its files
-   `<twig:Column>` without `width` takes what the columns with a width leave of the row (`width="120"` and none:
    120 px and the rest), as in MJML, instead of an equal share

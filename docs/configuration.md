---
title: Configuration
description: Every key of pholio.config.php, what it does and what happens when you omit it.
icon: settings
---

The configuration is one PHP file returning one array. It holds data only: no
classes, no environment lookups, no side effects. It is optional: every key has a
default, so a project directory with a `content/` folder builds without one.
`pholio init` writes a small `pholio.config.php`, and
`pholio.config.example.php` in the repository root shows every key with
comments.

Pholio looks for the configuration in this order: the file passed with
`--config`; otherwise `pholio.config.php` in the project directory (the `[dir]`
argument, default the current directory); otherwise the defaults, with paths
relative to the project directory. `--config` together with a `[dir]` argument
is a usage error.

`src/Config.php` validates the file before anything is built. An unknown key,
a value of the wrong type, an empty required value, an unknown icon name or a
planned key set to anything but its default stops the command with exit code 2
and names the key path, for example
`pholio: unknown key: search.tokenize (did you mean "tokenizer"?)`. The file
is PHP: a syntax error or an exception in it is reported the same way, with
the file and line it happened at.

## Rules for values

**Required** keys must be set and must not be empty or blank. `title`,
`content_dir` and `output_dir` have defaults but must not be set to an empty
string either.

**Paths** (`content_dir`, `output_dir`, `copy` sources, `content.asset_root`,
`theme.palette_css`, `redirects_file`, `share_card.logo`, `share_card.fonts.*`) are absolute or relative to the directory
of the configuration file, not to the directory you run `pholio` from.

**URL paths** start with `/`. Trailing slashes are optional and removed: every
generated URL has none, except the site root `/`. A URL with a scheme
(`https://…`) is kept as written.

**Placeholders** are resolved in URL and text values:

- `{site}`: the `title`
- `{home}`: the start page URL, from `base_path`
- `{docs}`: the docs root URL, from `docs_path`
- `{assets}`: the theme asset URL, from `asset_base`

**Planned** keys are part of the schema so a configuration that uses them fails
with a clear `planned: <key>` message instead of `unknown key`. They accept
only their default value until the feature exists.

## Site

| Key | Default | Meaning |
| --- | --- | --- |
| `title` | `Documentation` | Site name: header wordmark, `<title>`, `{site}` |
| `title_template` | `{title} – {site}` | Page `<title>` pattern |
| `logo` | `null` | Logo URL next to the wordmark. `null` shows the wordmark only |
| `logo_size` | `24` | Logo width and height in pixels |
| `home_link` | `{home}` | Where the wordmark links |
| `base_url` | `null` | Origin for `<link rel="canonical">` on every page, e.g. `https://docs.example.org` without a path (`base_path` adds it). `null` uses `site.url`; with neither, no canonical link is written. Open Graph and the sitemap use `site.url` |
| `base_path` | `/` | URL of the start page. `/docs/` when the site sits in a subfolder |
| `docs_path` | `null` | URL of the docs root. `null` uses `base_path` |
| `docs_root_suffix` | `null` | Path appended to the docs root page, e.g. `/overview`. Needed when the docs root and the start page would share one URL |
| `asset_base` | `pholio/` | URL of the theme's CSS, JavaScript, fonts and licenses. Relative to `base_path` unless it starts with `/` or a scheme. The default keeps `/assets/` free for the site's own files |
| `language` | `en` | `<html lang>`, the interface strings and the default search tokenizer. Shipped: `en`, `de`. Any other language needs `translations` for every key |
| `translations` | `[]` | Interface string overrides, translation key => text. An unknown key is an error |

When a start page is configured and `docs_path` equals `base_path`, a content
page at the docs root would collide with the start page. The build stops and
asks for `docs_root_suffix`, a different `docs_path`, or `home => null`.

## Input and output

| Key | Default | Meaning |
| --- | --- | --- |
| `content_dir` | `content` | Markdown sources and `meta.json` tree files |
| `output_dir` | `public` | Directory of the start page's `index.html`. `pholio build` writes into it and deletes nothing. Must not be `content_dir` or a directory inside it: the next build would read the output as content |
| `content.extensions` | `['md']` | File extensions read as pages, without the dot. At least one |
| `content.link_prefix` | `null` | URL prefix of internal links in the content that is rewritten to the docs root. With `'/handbook'`, a link to `/handbook/guide` in the content points at `{docs}/guide` in the output. `null` leaves links as written |
| `content.asset_prefix` | `null` | URL prefix of image sources in the content that is rewritten to `content.asset_target`. `null` leaves image sources as written |
| `content.asset_target` | `{docs}` | URL that `content.asset_prefix` maps to |
| `content.asset_root` | `null` | Directory that mirrors `content.asset_target`, used to read image width and height. `null` resolves images against `content_dir` |
| `content.frontmatter_aliases` | `[]` | Extra frontmatter names mapped onto allowed ones, e.g. `['date' => 'updated']` |
| `copy` | `assets` => `{home}/assets` | Source directory => URL directory, copied into the output verbatim, without `*.md` files. Without the key, `assets/` is published at `/assets/` when it exists; an explicit `copy` replaces that default |
| `output.keep` | `[]` | Paths below `output_dir` that Pholio neither writes nor reports in `pholio check`. A directory covers everything below it |

Rewriting happens at a path boundary only: `/handbook` matches `/handbook` and
`/handbook/guide`, never `/handbooks`.

## Navigation

`nav` is the list of header links, rendered in the header and in the mobile
drawer. A link with an `icon` shows it before its title. With `icon_only` the
header shows the icon alone and the title becomes the link's accessible name;
on the start page such a link is an icon button next to the theme switch, and
in the collapsed menu it sits beside the switch. The mobile drawer of the docs
layout always shows icon and title.

| Key | Default | Meaning |
| --- | --- | --- |
| `nav` | `[]` | List of header links |
| `nav[].title` | required | Link text |
| `nav[].href` | required | Link target. Write internal URLs without a trailing slash, as the generated pages have none |
| `nav[].active` | `exact` | `exact`: current on that URL only. `prefix`: also current on every page below it |
| `nav[].external` | `false` | Opens in a new tab with `rel="noreferrer noopener"` |
| `nav[].icon` | `null` | [lucide](https://lucide.dev/icons) icon before the title. An unknown name stops the build and lists the closest names |
| `nav[].icon_only` | `false` | Shows the icon without the title in the header. Needs `nav[].icon` |

## Start page

`home` describes the landing page at `base_path`. Leave it `null` to make the
first content page the root.

| Key | Default | Meaning |
| --- | --- | --- |
| `home` | `null` | The start page, or `null` for none |
| `home.title` | `{site}` | `<title>` of the start page |
| `home.hero` | `null` | The hero section, or `null` to leave it out |
| `home.hero.kicker` | `''` | Small line above the headline |
| `home.hero.headline` | required | The headline. `\n` starts a new line |
| `home.hero.lead` | `''` | Paragraph under the headline |
| `home.hero.command` | `null` | A shell command under the lead, such as the install line, as a code block with a copy button |
| `home.hero.image` | `null` | Background image URL |
| `home.hero.image_dark` | `null` | Background image URL for the dark scheme |
| `home.hero.icon` | `null` | Square icon URL above the kicker |
| `home.hero.icon_size` | `48` | Icon width and height in pixels |
| `home.hero.buttons` | `[]` | Buttons under the lead |
| `home.hero.buttons[].label` | required | Button text |
| `home.hero.buttons[].href` | required | Button target |
| `home.hero.buttons[].variant` | `primary` | `primary` or `secondary` |
| `home.hero.buttons[].icon` | `null` | lucide icon after the label |
| `home.cards` | `null` | The card grid, or `null` to leave it out |
| `home.cards.title` | `''` | Heading above the grid |
| `home.cards.link_label` | `null` | Link text on each card. `null` uses the translation of `Open(home card)` |
| `home.cards.from_tree` | `false` | One card per root folder, from its `meta.json` title, description and icon |
| `home.cards.items` | `[]` | Explicit cards, in this order |
| `home.cards.items[].title` | required | Card title |
| `home.cards.items[].description` | `''` | Card text |
| `home.cards.items[].href` | required | Card target |
| `home.cards.items[].icon` | `null` | lucide icon |

## Theme

The theme has a light and a dark color scheme with static colors. `theme.light`
and `theme.dark` map single color token names, without the `--color-fd-` prefix,
to CSS colors, `theme.tokens` sets fonts, radii and other design tokens,
and `theme.palette_css` adds a stylesheet of your own. The build
writes the token maps and then the stylesheet at the palette marker
`/* @pholio:palette */` in `theme/css/tokens.css`. The block is unlayered, so it
wins over the default tokens, and the stylesheet wins over the token maps.
Anything you leave out keeps its default.

| Key | Default | Meaning |
| --- | --- | --- |
| `theme.light` | `[]` | Token => color for the light scheme |
| `theme.dark` | `[]` | Token => color for the dark scheme |
| `theme.tokens` | `[]` | Design token => CSS value for both schemes: fonts, radii and any other custom property of the theme |
| `theme.palette_css` | `null` | Stylesheet inserted after the token maps, for palettes a token map can't express |
| `theme.font_class` | `''` | Extra class on `<html>` |
| `theme.hotkey` | `d` | Key that toggles the color scheme |
| `theme.default_scheme` | `system` | Scheme before the visitor chooses one: `system` follows the device, `light` or `dark` sets it (and is the static state without JavaScript). A visitor's own choice still wins |
| `theme.custom_css` | `null` | Stylesheet appended after the whole theme CSS, for rules of your own |
| `theme.code.light` | `github-light` | Code highlighting theme of the light scheme: a bundled theme's name or the path of a TextMate theme file (`.json`) |
| `theme.code.dark` | `github-dark` | The same for the dark scheme |

The tokens are `background`, `foreground`, `muted`, `muted-foreground`,
`popover`, `popover-foreground`, `card`, `card-foreground`, `border`, `primary`,
`primary-foreground`, `secondary`, `secondary-foreground`, `accent`,
`accent-foreground` and `ring`.

```php title="pholio.config.php"
'theme' => [
    'light' => ['primary' => 'hsl(220 85% 45%)'],
    'dark' => ['primary' => 'hsl(220 90% 70%)'],
],
```

### Design tokens

`theme.tokens` sets the theme's other custom properties, without the leading
`--`, for both color schemes. The ones a brand usually changes:

| Token | Default | Meaning |
| --- | --- | --- |
| `font-text` | `Inter, Inter Fallback` | Text font of the whole site |
| `font-mono` | the system monospace stack | Code font |
| `radius-sm`, `radius-md`, `radius-lg`, `radius-xl`, `radius-2xl` | `.25rem` … `1rem` | Corner radii, from small controls to cards and dialogs |
| `tracking-tight` | `-.025em` | Letter spacing of large headings |

```php title="pholio.config.php"
'theme' => [
    'tokens' => [
        'font-text' => '"IBM Plex Sans", ui-sans-serif, system-ui, sans-serif',
        'radius-lg' => '.3rem',
    ],
    'custom_css' => 'theme.css',
],
```

A token name is lowercase letters, digits and hyphens; a value can't contain
`;`, `{` or `}`. Tokens are written as a `:root` block at the palette marker,
before the color maps.

### Your own rules

`theme.custom_css` is appended after the whole theme stylesheet, unlayered, so
its rules win over the theme's. Use it for what a token can't express, such as
`@font-face` rules for a font you serve yourself. Write `url()` values as
published URLs, for example `url("/assets/fonts/plex-sans-400.woff2")` for a
file in the copied `assets/` folder, because the stylesheet is served from the
theme's asset directory.

### Code themes

Fenced code is colored at build time with a light and a dark TextMate theme.
The bundled ones are `github-light` and `github-dark`. For colors of your own,
such as a monochrome scheme, give the path of a theme file in the format VS Code
and Shiki use, relative to the configuration file:

```php title="pholio.config.php"
'theme' => [
    'code' => ['light' => 'code-light.json', 'dark' => 'code-dark.json'],
],
```

```json title="code-light.json"
{
  "name": "mono-light",
  "type": "light",
  "colors": { "editor.foreground": "#0a0a0a", "editor.background": "#ffffff" },
  "tokenColors": [
    { "scope": ["comment", "punctuation.definition.comment"], "settings": { "foreground": "#686868" } }
  ]
}
```

Scopes without a rule take `editor.foreground`. Check that every color reaches a
contrast of 4.5:1 against the code block's background.

<Callout type="warn" title="Give tokens as opaque colors">
The theme derives translucent variants of a token with `color-mix(in oklab, …)`,
the way Tailwind v4 does. A token with its own alpha channel multiplies with
those steps and ends up fainter than intended.
</Callout>

## Document head

| Key | Default | Meaning |
| --- | --- | --- |
| `head.icons` | `[]` | `<link>` icons, in this order |
| `head.icons[].rel` | required | `icon`, `apple-touch-icon`, … |
| `head.icons[].type` | `null` | MIME type |
| `head.icons[].sizes` | `null` | `sizes` attribute |
| `head.icons[].href` | required | Icon URL |
| `head.preload` | `[]` | Files to fetch early, in this order |
| `head.preload[].href` | required | File URL |
| `head.preload[].as` | `font` | `font`, `style`, `script` or `image` |
| `head.preload[].type` | `null` | MIME type, such as `font/woff2` |
| `head.manifest` | `null` | Web app manifest URL |
| `head.theme_color` | `null` | `<meta name="theme-color">` |

Preload the web fonts a site loads through `theme.custom_css`, so the text
doesn't jump when they arrive. A font is fetched in CORS mode
(`crossorigin="anonymous"`), as the browser requires for fonts:

```php title="pholio.config.php"
'head' => [
    'preload' => [
        ['href' => '/assets/fonts/plex-sans-400.woff2', 'type' => 'font/woff2'],
    ],
],
```

## Search

The index is written at build time and loaded by the browser the first time the
search dialog opens.

| Key | Default | Meaning |
| --- | --- | --- |
| `search.enabled` | `true` | `false` removes the search field and its small trigger, the search dialog, the ⌘K hotkey (it stays the browser's) and the index file |
| `search.index_path` | `search-index.json` | Index file, relative to the docs root |
| `search.tokenizer` | `null` | `english` or `german`. `null` follows `language`: a language starting with `de` gives `german`, anything else `english` |
| `search.hotkey` | `['⌘', 'K']` | Keys shown in the search field |

Both tokenizers lowercase, fold diacritics and ligatures (`ä` → `a`, `ß` → `ss`),
split at everything but letters and digits and also index hyphenated words
joined, so "chat export", "chat-export" and "chatexport" find the same page.
`german` additionally reads `ae`, `oe` and `ue` as `a`, `o` and `u`, so
"Passwörter" and "Passwoerter" meet. Queries drop common stopwords ("wie", "ich",
"the", …; `german` drops German and English ones) unless nothing else is left, and
match inflected forms loosely, so "logs" also finds "Logging". Words a page does not
use itself can be added with the `keywords` frontmatter key.

## Server

| Key | Default | Meaning |
| --- | --- | --- |
| `redirects` | `[]` | Old path => new path, or a list of `from`, `to`, `reason` |
| `redirects_file` | `null` | JSON file with a list of `from`, `to`, `reason`, appended to `redirects` |
| `server.htaccess` | `true` | Write `.htaccess` into `output_dir` |
| `server.csp` | strict default | `Content-Security-Policy` header in `.htaccess`. Must not contain `"` |

The generated `.htaccess` is the only server file Pholio writes. It sets
security headers and MIME types, maps slashless page URLs to their
`index.html`, and turns every redirect into a 301 rule. A redirect's `from` must
lie below `base_path`, and its `to` must be a path. A redirect may point at
another redirect, but a chain that returns to its start stops the build, and so
does a redirect whose `from` is a page of this build: the server would answer
with the redirect and never show the page.

## Agents

What a build publishes for AI agents: a Markdown twin of every page, `llms.txt`,
`llms-full.txt`, `skill.md`, the agent card, `robots.txt`, `sitemap.xml`, JSON-LD and
the discovery headers. [Agents](agents.md) describes each file.

| Key | Default | Meaning |
| --- | --- | --- |
| `site.url` | `null` | Origin the site is served from, e.g. `https://docs.example.org`, without a path (`base_path` adds it). Makes the URLs in the agent files absolute. `sitemap.xml` and `.well-known/agent-card.json` need it and are skipped with a warning while it is `null`; the Open Graph tags and [share cards](#share-cards) need it too |
| `site.description` | `null` | One sentence about the site for `llms.txt`, `skill.md`, the agent card, JSON-LD and the site's share card. `null` uses `home.hero.lead`, then the root `meta.json` description |
| `agents.enabled` | `true` | `false` turns every agent file and the page actions off |
| `agents.markdown` | `true` | `<page>.md` next to every page, and `index.md` for the start page |
| `agents.llms_txt` | `true` | `llms.txt` and `.well-known/llms.txt` |
| `agents.llms_full_txt` | `true` | `llms-full.txt` and `.well-known/llms-full.txt` |
| `agents.skill` | `true` | `skill.md` and the Agent Skills indexes below `.well-known/` |
| `agents.agent_card` | `true` | `.well-known/agent-card.json` (needs `site.url`) |
| `agents.robots_txt` | `true` | `robots.txt`, unless a `copy` directory or `output.keep` provides one |
| `agents.sitemap` | `true` | `sitemap.xml` (needs `site.url`) |
| `agents.structured_data` | `true` | JSON-LD in every page's `<head>` |
| `agents.headers` | `true` | The `Link` and `X-Llms-Txt` headers and content negotiation in `.htaccess`, the `_headers` file and `pholio dev` |
| `agents.page_actions` | `true` | "Copy page" next to the page title, with a menu to copy the page or open it in ChatGPT or Claude. Off when `agents.markdown` is off |
| `agents.instructions` | `null` | Text of the `## Notes for agents` section in `llms.txt` and `skill.md`; the heading follows `language` |
| `agents.exclude` | `[]` | Globs matched against page URLs (`/guide/internal/*`) and content file paths (`internal/*.md`); matching pages stay out of `llms.txt`, `llms-full.txt` and `skill.md`. `*` also matches `/` |

A page with `noindex: true` in its frontmatter is still built, but left out of
`llms.txt`, `llms-full.txt`, `skill.md` and `sitemap.xml`, and gets
`<meta name="robots" content="noindex">`.

## Share cards

What a link to the site shows in chat apps, social networks and search results.
With `site.url` set, every page's `<head>` gets the Open Graph tags (`og:type`,
`og:site_name`, `og:title`, `og:description`, `og:url`) and the X tags
(`twitter:card`, `twitter:title`, `twitter:description`), from the page's
frontmatter `title` and `description`; the docs root, when it is published at
the start page's URL, takes the site's `title` as `og:title`. The share cards are on by default then:
the build draws one PNG per page, 1200 × 630 pixels, and the tags name it as
`og:image` and `twitter:image` with `twitter:card` `summary_large_image`.

- **`og.png`** next to the start page is the site card: logo and brand large,
  `site.description`, the host. The start page uses it, or the docs root when it
  is published at the start page's URL.
- **`og/<page>.png`** is a page's card, at its published path: `/guide/install`
  gets `og/guide/install.png`. Logo and brand at the top, the title large (up to
  three lines, shrinking from 72 to 40 pixels until it fits), the description
  muted (up to two lines, then an ellipsis), host and path at the bottom.

The cards are drawn in PHP while the site builds, from TrueType fonts and an
SVG logo, so they need no browser, network or image library; writing PNG needs
the PHP extension `zlib`, which nearly every PHP build has. A build with cards
and without `zlib` stops with exit code 2. A card is not drawn when a `copy`
directory or `output.keep` provides its file, so a hand-made `og.png` replaces
the generated one.

| Key | Default | Meaning |
| --- | --- | --- |
| `share_card.enabled` | `null` | `null` draws the cards when `site.url` is set. `false` draws none; the Open Graph tags stay, with `twitter:card` `summary`. `true` without `site.url` is an error |
| `share_card.logo` | `null` | SVG file of the logo on the cards. `null` uses the file behind `logo` when a `copy` directory holds it, and an error names the key when that is not an SVG. `false` draws the cards without a logo |
| `share_card.brand` | `null` | Name next to the logo. `null` uses `title` |
| `share_card.fonts.text` | `null` | TrueType file (`.ttf` with `glyf` outlines) for the description and the URL. `null` uses the bundled Inter Regular |
| `share_card.fonts.heading` | `null` | TrueType file for the title and the brand. `null` uses the bundled Inter SemiBold |
| `share_card.colors.background` | `null` | Card background. `null` uses `theme.light.background`, else the light scheme's default |
| `share_card.colors.foreground` | `null` | Title and brand. `null` uses `theme.light.foreground` |
| `share_card.colors.muted` | `null` | Description and URL. `null` uses `theme.light.muted-foreground` |
| `share_card.colors.accent` | `null` | The bar along the bottom edge. `null` uses `theme.light.primary` |

Colours are opaque CSS colours: `#rgb`, `#rrggbb`, `rgb()` or `hsl()`. A colour
taken from `theme.light` in another form, such as `oklch()`, is an error that
names the `share_card.colors` key to set.

**The logo** is an SVG of filled shapes: `<svg>`, `<g>`, `<rect>` (also with
`rx`/`ry`), `<circle>`, `<ellipse>`, `<polygon>` and `<path>` (every command but
arcs), filled with a colour, `none` or `currentColor` (the foreground colour).
Anything else that changes what is painted, such as strokes, transforms,
gradients, opacity, `style`, text or `evenodd`, is an error with its line
number, so the card never shows a logo that differs from the browser's; convert
strokes to outlines first. `shape-rendering="crispEdges"` on the root keeps a
pixel-art logo sharp by snapping it to whole pixels.

**Fonts** must be static TrueType fonts: WOFF, WOFF2, CFF-flavoured OpenType
(`.otf`) and collections are refused with a message. Kerning comes from the
font's `GPOS` `kern` feature. There is no fallback font: when a title,
description, URL or brand contains a character the font has no glyph for, the
build stops with exit code 3, the page file and the character
(`"漢" (U+6F22)`), instead of drawing an empty box. Point
`share_card.fonts` at fonts that cover the site's languages, or set
`share_card.enabled` to `false`.

A card's pixels depend only on its text, the fonts, the logo and the colours.
The PNG's compressed bytes can differ between zlib versions, so `pholio check`
compares PNG files by their decompressed image data.

## Profiles

| Key | Default | Meaning |
| --- | --- | --- |
| `profiles` | `[]` | Profile name => partial configuration |

`--profile <name>` merges that partial configuration recursively over the base
before validation, for example a staging build under another `base_path`.
Unknown keys inside every profile are errors even when the profile isn't
selected, and profiles can't be nested.

## Extension points

| Key | Default | Meaning |
| --- | --- | --- |
| `slots` | `[]` | Slot name (`sidebar`, `toc`, `footer`, `home`) => PHP file returning HTML |
| `components` | `[]` | Planned: custom content tags registered in PHP |
| `strict_content` | `false` | `true`: a page without a `description` in its frontmatter stops the build (exit 3), listing every such page |

### Slots

A slot puts HTML of your own at a fixed place in a layout.

| Slot | Place |
| --- | --- |
| `home` | After the hero and cards, or after the article body at the site root when `home` is `null`. Useful for a video or podcast player. |
| `sidebar` | Below the page tree, in the sidebar and in the drawer on small screens |
| `toc` | Below the table of contents; a page without headings has no table of contents and so no slot |
| `footer` | Below the previous and next links, at the end of the article |

```php
'slots' => [
    'footer' => 'slots/footer.php',
],
```

```php
<?php
// slots/footer.php

return '<p class="site-note">Found a mistake? <a href="https://example.com/edit">Edit this page</a></p>';
```

The file is PHP, like the configuration file: the build runs it once and it
returns one string. That string goes into the selected layout as it is, not escaped
and not passed through Markdown, inside
`<div class="nd-slot nd-slot-footer" data-slot="footer">`; style it through
`theme.custom_css`. A slot that returns an empty string prints nothing.

The output stays static: the HTML is fixed at build time and the same on every
page, and no PHP reaches the output. An unknown slot name, a missing file, a
file that returns something other than a string and a PHP error in the file
stop the command with exit code 2 and the slot's key. `pholio dev` rebuilds
when a slot file changes. Links and images in a slot are checked like those of
a page.

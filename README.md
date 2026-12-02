🇪🇸 [Leer en español](README.es.md)

# AI SEO Autofill (Demo)

**A WordPress plugin that fills in the focus keyword, SEO title and meta description of posts, pages, WooCommerce products, categories and tags with AI (Google Gemini), in the background. Works with Yoast SEO or Rank Math.**

`PHP` · `WordPress` · `WooCommerce` · `Yoast SEO` · `Rank Math` · `Action Scheduler` · `Gemini API`

> Reduced demo of a proprietary plugin, published as a portfolio piece.
> All rights reserved: see [LICENSE](LICENSE). *Versión de demostración de un plugin propio, publicada como portafolio.*

<!-- Add a screenshot or GIF here, for example: ![Settings](docs/settings.png) -->

## What it does

1. Finds the posts, pages, products, categories or tags where any of the SEO or social fields is empty.
2. Asks **Google Gemini** for a JSON object with a keyword, an SEO title (max. 60 characters), a meta description (120–150 characters) and a social title and description.
3. Picks the social image (featured image → product gallery → first image in the content → category thumbnail) with no AI involved.
4. Validates and cleans the result (HTML stripped, trimmed at a word boundary) and, if the description is too long, asks the model to shorten it.
5. Fills in the X (Twitter) fields, the breadcrumb title and, with Rank Math, secondary keywords.
6. Saves the fields in the active SEO plugin (Yoast SEO or Rank Math, auto-detected) — post meta for content, taxonomy meta for categories and tags — and asks Yoast to rebuild the indexable so the change shows up immediately.

Everything runs **in the background** with Action Scheduler: tasks are staggered to respect the free-tier rate limit of Gemini, and failures are retried with increasing waits.

## Media library

It can also fill in the **title, alt text, caption and description** of images in the media library, with Gemini looking at a reduced copy of the image (works without an SEO plugin). In the demo it runs in batches and with a bulk action, and counts towards the demo limit.

## What you can review here

- **Architecture:** object-oriented PHP, a `final` class using the singleton pattern, constants for option keys, hooks and the meta keys of each SEO plugin, behind a small abstraction layer (one code path for posts and terms, Yoast and Rank Math).
- **Security:** capability checks (`manage_options`, `edit_post`, `edit_term`), nonces on every admin action, input sanitization (`sanitize_*`) and output escaping (`esc_*`, `wp_kses_post`).
- **API key handling:** it can be defined in `wp-config.php` (`WCSAID_API_KEY`) and takes priority over the database; the saved key is never printed back, only a mask.
- **Robustness:** tolerant extraction of JSON from the model response, a self-correction round when the meta description is too long, retries with backoff (up to 5), and a clear message for free-tier limits (HTTP 429).
- **WordPress / WooCommerce integration:** Action Scheduler (async and single actions, grouped), Settings API, `admin_post_*`, post-type list bulk actions, term row actions, transients for the dry-run results, and Yoast's indexable rebuild.
- **Admin UX:** progress panel (bar, estimated time left, average AI time), live auto-refresh while the queue is busy, a dry run that saves nothing, an error table, and a built-in help section.
- **Internationalization:** every user-facing string goes through the WordPress i18n API with a text domain, a `.pot` template and a bundled Spanish translation; the output language of the generated SEO texts defaults to the site language.
- **Coexistence:** its own prefixes (`WCSAID`, `wcsaid_*`) so it can live alongside the full version on the same site.

## Demo limits

- At most **10 items** processed in total, and **3 per batch or test**.
- It **never overwrites** texts that already exist.
- No automatic fill-in when content is saved, and no WP-CLI command.
- A single AI provider (Google Gemini).

## The full version (private)

The full version is a separate product and is not part of this repository. It includes:

- Automatic fill-in when content or a category/tag is created or edited.
- Unlimited batches, plus manual bulk actions to regenerate (overwrite) existing texts, and per-type/taxonomy selection.
- A WP-CLI command (`wp wcsai run`) with dry-run, overwrite and scope options.

If you are interested, I would be happy to show you a demo or discuss a commercial license.

## Requirements

WordPress 6.5+, PHP 7.4+, **WooCommerce** (provides Action Scheduler), **Yoast SEO or Rank Math** and a Google Gemini API key (free at [aistudio.google.com/apikey](https://aistudio.google.com/apikey)).

## Installation (for evaluation only)

On a **local or staging** WordPress site: *Plugins → Add New → Upload Plugin* with the zip of the `ai-seo-autofill-demo/` folder, activate it, and in *Settings → AI SEO Autofill (Demo)* paste the Gemini API key. Use *Test with 3 items* first: it saves nothing.

The admin interface is translatable: it is written in English and follows your WordPress language. A Spanish translation is included (any `es_*` locale uses it).

## Structure

```
ai-seo-autofill-demo/
├── ai-seo-autofill-demo.php
└── languages/
    ├── ai-seo-autofill-demo.pot          # template for new translations
    ├── ai-seo-autofill-demo-es_ES.po     # Spanish source
    └── ai-seo-autofill-demo-es_ES.mo     # Spanish compiled
```

## License and commercial use

All rights reserved. See the [LICENSE](LICENSE) file.
To use the plugin on a website or to acquire a commercial license,
contact me at **[mintuicion.com](https://mintuicion.com)**.
Unauthorized use may lead to claims, including takedown requests (DMCA)
sent to hosting providers and platforms.

## Author

**Juan Jiménez-Castellanos-Carmona** (Mintuicion) · [mintuicion.com](https://mintuicion.com)

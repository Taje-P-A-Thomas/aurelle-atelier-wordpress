# Aurelle Scents (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/aurelle-atelier-wordpress/actions/workflows/ci.yml/badge.svg)

Custom WordPress code for **Aurelle Scents**, a designer fragrance shop with a scent finder quiz, gift sets and travel atomisers. It is a concept shop: the brand, people and products are made up, and it runs on sample data.

**Live site:** https://aurelle.42web.io

Built by Taje Thomas.

## Features

- Four-question scent finder (who it is for, scent family, occasion, budget) that suggests three fragrances with add-to-cart buttons
- Fragrance notes panel (top, heart, base) on product pages and the scent family under each product in the shop
- Customer reviews wall with average rating and a review form (honeypot, nonce, server-side checks); new reviews wait for approval in the dashboard
- Review rating, scent and town can only be changed by people who may edit that review
- Realistic Jamaican prices, shown as J$ with no cents, and clean star ratings
- Search description, social preview tags and a "Concept site" note on every page

## Stack

WordPress · WooCommerce (installed on the host) · PHP 7.4+ · JavaScript (vanilla, inline) · CSS · MySQL · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** `aurelle-atelier/aurelle-atelier.php`, the Aurelle Atelier plugin (shortcodes `[as_scent_finder]` and `[as_reviews]`, the `as_review` post type and its fields, the product notes panel), and `mu-plugins/aurelle-enhancements.php` (one-time price fixes, the "Lovely Cherie" product link, star ratings, search description, concept note, J$ prices).
- **Custom theme (in this repo):** `themes/aurelle-atelier/`, the Aurelle Atelier theme the site runs (see [Theme](#theme) below).
- **Stock (not in this repo):** WordPress itself, WooCommerce and the other plugins installed on the host.

## Folder layout

```
aurelle-atelier/
  aurelle-atelier.php         Aurelle Atelier plugin
mu-plugins/
  aurelle-enhancements.php    site enhancements (loads on its own)
themes/
  aurelle-atelier/            Aurelle Atelier theme 1.0.2 (its own README, tests and zip script)
tests/                        PHP tests for the site code (php tests/run.php)
phpcs.xml.dist                PHPCS rules (site code and theme)
composer.json, composer.lock  PHPCS and the WordPress standard
```

## Theme

The site runs its own classic theme, **Aurelle Atelier** (slug `aurelle-atelier`, version 1.0.2), in [`themes/aurelle-atelier/`](themes/aurelle-atelier/). It was made for **Aurelle (Aurelle Scents), a concept fragrance boutique**: an elegant white header with a serif wordmark, a deep burgundy and magenta palette, and Playfair Display headings with Inter for body text. It is built to carry the site's own plugin and page-builder content, so it fires every standard WordPress hook, renders page content full width and supports WooCommerce.

- **What's custom:** all of it. Every template, the stylesheet and the menu script were written for this site; there is no parent theme or theme framework. Only the Google Fonts it loads come from outside.
- **Build the upload zip:** `cd themes/aurelle-atelier && npm run build:zip` (or `bash themes/aurelle-atelier/scripts/build-zip.sh`) writes `themes/aurelle-atelier/dist/aurelle-atelier.zip` from the last commit, holding the theme files only (no checks, tests or tools).
- **Install it:** in WordPress go to **Appearance → Themes → Add New Theme → Upload Theme**, choose the zip and click **Install Now**; on the live site choose **Replace active with uploaded**. Menus, widgets, settings and content stay as they are.
- **More:** the theme's own [README](themes/aurelle-atelier/README.md) lists its features, files and menu locations.

## Install

1. Install and activate WooCommerce (the plugin declares it as required).
2. Copy `aurelle-atelier/` into `wp-content/plugins/` and activate **Aurelle Atelier** under Plugins.
3. Copy `mu-plugins/aurelle-enhancements.php` into `wp-content/mu-plugins/`; its one-time changes run on the next page load.
4. Add `[as_scent_finder]` and `[as_reviews]` to the pages that should show them.
5. Build and upload the theme as described under [Theme](#theme).

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the site code and the theme (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
composer test            # the site code's tests (tests/) and the theme's (themes/aurelle-atelier/tests/)
cd themes/aurelle-atelier && npm ci && npm run lint && npm run format:check   # ESLint and Prettier on the theme's JavaScript and CSS
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), a JSON check, PHPCS, the site code's and the theme's tests, ESLint and Prettier on the theme, and a build of the theme's upload zip on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly (the theme's files included), and that only people who may edit a review can change its rating, scent or town. The theme's tests also check that the version in style.css matches functions.php and every file loaded or linked by path exists, and that every menu location and widget area the templates use is registered.

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.

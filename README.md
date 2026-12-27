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
- **Stock (not in this repo):** WordPress itself, the site's theme, WooCommerce and the other plugins installed on the host.

## Folder layout

```
aurelle-atelier/
  aurelle-atelier.php         Aurelle Atelier plugin
mu-plugins/
  aurelle-enhancements.php    site enhancements (loads on its own)
tests/                        PHP tests (php tests/run.php)
phpcs.xml.dist                PHPCS rules
composer.json, composer.lock  PHPCS and the WordPress standard
```

## Install

1. Install and activate WooCommerce (the plugin declares it as required).
2. Copy `aurelle-atelier/` into `wp-content/plugins/` and activate **Aurelle Atelier** under Plugins.
3. Copy `mu-plugins/aurelle-enhancements.php` into `wp-content/mu-plugins/`; its one-time changes run on the next page load.
4. Add `[as_scent_finder]` and `[as_reviews]` to the pages that should show them.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the custom code (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
php tests/run.php        # the tests in tests/
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), PHPCS and the tests on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly, and that only people who may edit a review can change its rating, scent or town.

# Aurelle Scents (concept WordPress site)

![CI](https://github.com/Taje-P-A-Thomas/aurelle-atelier-wordpress/actions/workflows/ci.yml/badge.svg)

Custom WordPress code for **Aurelle Scents**, a designer fragrance shop with a scent finder quiz, gift sets and travel atomisers. It is a concept shop: the brand, people and products are made up, and it runs on sample data.

**Live site:** https://aurelle.42web.io

Designed and Developed by Tajé Pierre André Thomas.

## Screenshots

From the live site, January 2027.

| | |
| --- | --- |
| ![Home: find the scent that feels like you](docs/screenshots/home.jpg)<br>Home: find the scent that feels like you | ![Scent Finder results](docs/screenshots/scent-finder.jpg)<br>Scent Finder results |

## Features

- Four-question scent finder (who it is for, scent family, occasion, budget) that suggests three fragrances with add-to-cart buttons
- Fragrance notes panel (top, heart, base) on product pages and the scent family under each product in the shop
- Customer reviews wall with average rating and a review form (honeypot, nonce, server-side checks); new reviews wait for approval in the dashboard
- Review rating, scent and town can only be changed by people who may edit that review
- Realistic Jamaican prices, shown as J$ with no cents, and clean star ratings
- Search description, social preview tags and a "Concept site" note on every page
- PayPal sandbox test checkout (no real money): a "PayPal (test sandbox)" payment method in the shop
- A dashboard widget, "at a glance": scent reviews, with what is waiting in amber, what is done in green and what is closed in grey
- Colours with a clear meaning: the Top, Heart and Base note labels use a darker gold that reads at AA contrast (the light gold was 2.4:1)

## Stack

WordPress · WooCommerce (installed on the host) · PHP 7.4+ · JavaScript (vanilla, inline) · CSS · MySQL · InfinityFree hosting

## What's custom and what's stock

- **Custom (in this repo):** `aurelle-atelier/aurelle-atelier.php`, the Aurelle Atelier plugin (shortcodes `[as_scent_finder]` and `[as_reviews]`, the `as_review` post type and its fields, the product notes panel), and `mu-plugins/aurelle-enhancements.php` (one-time price fixes, the "Lovely Cherie" product link, star ratings, search description, concept note, J$ prices).
- **Custom theme (in this repo):** `themes/aurelle-atelier/`, the Aurelle Atelier theme the site runs (see [Theme](#theme) below).
- **PayPal test checkout (in this repo):** `paypal-sandbox-checkout/`, a plugin that adds PayPal sandbox test payments (no real money); see [PayPal test checkout (sandbox)](#paypal-test-checkout-sandbox).
- **Stock (not in this repo):** WordPress itself, WooCommerce and the other plugins installed on the host.

## Folder layout

```
aurelle-atelier/
  aurelle-atelier.php         Aurelle Atelier plugin
mu-plugins/
  aurelle-at-a-glance.php        the dashboard widget
  aurelle-enhancements.php    site enhancements (loads on its own)
themes/
  aurelle-atelier/            Aurelle Atelier theme 1.0.2 (its own README, tests and zip script)
paypal-sandbox-checkout/      PayPal test checkout plugin (sandbox only, no real money)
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
3. Copy `mu-plugins/aurelle-enhancements.php` into `wp-content/mu-plugins/` (and `mu-plugins/aurelle-at-a-glance.php`, the dashboard widget); its one-time changes run on the next page load.
4. Add `[as_scent_finder]` and `[as_reviews]` to the pages that should show them.
5. Build and upload the theme as described under [Theme](#theme).
6. Optional: install `paypal-sandbox-checkout/` for PayPal test payments, as described under [PayPal test checkout (sandbox)](#paypal-test-checkout-sandbox).

## PayPal test checkout (sandbox)

`paypal-sandbox-checkout/` is a small plugin that adds **PayPal sandbox test payments**: no real money moves, it only ever talks to PayPal's sandbox, and every payment box says "Test only: PayPal sandbox, no real money. Pay with a PayPal sandbox buyer account." The same plugin runs on all of Taje's WordPress concept sites, and this repo's copy holds only the parts this site uses.

**What visitors see on this site**

- **Shop (WooCommerce):** "PayPal (test sandbox)" is offered at checkout. The order is placed as pending, and the next page shows the PayPal test buttons for the order total.

Amounts are always worked out on the server from the site's own records (never taken from the browser). Prices in J$ are charged in US$ at a fixed demo rate, US$1 = J$155, and both amounts are shown. PayPal must report the payment as completed, in US$, for exactly that amount and reference before anything is marked paid, and each PayPal payment can be used only once. If the host can't reach PayPal, the visitor is told so and nothing is marked paid.

**Taje's steps**

1. **Install the plugin.** Zip the `paypal-sandbox-checkout/` folder (or use the ready-made `paypal-sandbox-checkout.zip`), then in WordPress go to **Plugins > Add New Plugin > Upload Plugin**, choose the zip, click **Install Now** and **Activate**. Until the keys are saved it does nothing visible: the site works exactly as before.
2. **Get sandbox keys.** On developer.paypal.com open **Apps & Credentials**, switch to **Sandbox**, and open (or create) an app. Copy its **Client ID** and **Secret**.
3. **Save them.** In WordPress go to **Settings > PayPal test checkout**, paste both and click **Save keys**. The secret is never shown again (the box just says it is saved). Click **Check connection**: "Connected" means this host can reach PayPal; "PayPal couldn't be reached from this host" means the host blocks calls out to PayPal, and the buttons would not work there.
4. **Turn on the payment method.** Go to **WooCommerce > Settings > Payments** and switch on **PayPal (test sandbox)**.
5. **Test it** with a sandbox buyer (personal) account from **Testing Tools > Sandbox Accounts** on developer.paypal.com. Paid test payments are listed at the bottom of **Settings > PayPal test checkout**.

## Checks

```bash
composer install         # PHP_CodeSniffer with the WordPress coding standard
vendor/bin/phpcs         # WordPress-Extra rules on the site code and the theme (see phpcs.xml.dist)
vendor/bin/phpcbf        # fixes formatting automatically
composer test            # the site code's tests (tests/) and the theme's (themes/aurelle-atelier/tests/)
cd themes/aurelle-atelier && npm ci && npm run lint && npm run format:check   # ESLint and Prettier on the theme's JavaScript and CSS
```

GitHub Actions runs a PHP syntax check (PHP 7.4 and 8.3), a JSON check, PHPCS, the site code's and the theme's tests, ESLint and Prettier on the theme, and a build of the theme's upload zip on every push to main and every pull request (the CI badge above). The tests check that every PHP file stops at once when it is opened directly (the theme's files included), and that only people who may edit a review can change its rating, scent or town. The theme's tests also check that the version in style.css matches functions.php and every file loaded or linked by path exists, and that every menu location and widget area the templates use is registered. A further test checks the PayPal test checkout's money format, its J$ to US$ demo conversion and its check of PayPal's answer (completed, US$, exact amount, same reference).

## Licence

GPL-2.0-or-later (GNU General Public License v2 or later). Copyright (c) 2026 Tajé Pierre André Thomas for his own code; see [LICENSE](LICENSE). Third-party files keep their own licences.

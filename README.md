# Aurelle Atelier

![CI](https://github.com/Taje-P-A-Thomas/aurelle-atelier-wordpress/actions/workflows/ci.yml/badge.svg)

WordPress plugin code for the Aurelle Atelier site.

## Contents

- `aurelle-atelier/` - the Aurelle Atelier plugin

## Install

Copy the `aurelle-atelier` folder into `wp-content/plugins/`, then activate **Aurelle Atelier** under Plugins in WordPress.

## Site enhancements (mu-plugin)

`mu-plugins/aurelle-enhancements.php` adds a search description and social preview tags, and a short "Concept site" note in the footer saying the site is a portfolio piece with sample names and prices. It also shows prices in J$ with no cents, sets realistic Jamaican prices, draws the star ratings cleanly and gives the "Lovely Cherie" product a proper link. Copy it into `wp-content/mu-plugins/`; its one-time changes run on the next page load.

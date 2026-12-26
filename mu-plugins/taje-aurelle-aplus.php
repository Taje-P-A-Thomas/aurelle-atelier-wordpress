<?php
/**
 * Plugin Name: Aurelle Scents A+ pass
 * Description: Believable J$ prices, a proper product address for Lovely Chérie, star ratings that read correctly, and J$ without cents. Built by Taje Thomas.
 * Version: 1.0.0
 * Author: Taje Thomas
 */
if (!defined('ABSPATH')) { exit; }
/* ---- Shared A+ helpers (Taje Thomas portfolio) ---- */
if (!function_exists('taje_aplus_buffer')) {
  // Page-level text fixes run on the finished HTML, so they reach content, menus and template parts alike.
  function taje_aplus_buffer($html) {
    if (stripos($html, '<html') === false) { return $html; }
    // Footer social links that point at nothing (bare instagram.com, tiktok.com home): drop the list item.
    $html = preg_replace('#<li\b[^>]*>\s*<a\b[^>]*href="https?://(?:www\.)?(?:instagram\.com/+|tiktok\.com/\?lang=en|facebook\.com/?)"[^>]*>.*?</a>\s*</li>#is', '', $html);
    $map = apply_filters('taje_aplus_strtr', array());
    if ($map) { $html = strtr($html, $map); }
    foreach ((array) apply_filters('taje_aplus_regex', array()) as $re => $rep) { $html = preg_replace($re, $rep, $html); }
    return $html;
  }
  add_action('template_redirect', function () {
    if (is_admin() || wp_doing_ajax() || is_feed() || (defined('REST_REQUEST') && REST_REQUEST) || isset($_GET['taje_polish_report'])) { return; }
    ob_start('taje_aplus_buffer');
  }, 1);
  // Jamaican dollars read as J$ with no cents, the way local shops price.
  function taje_aplus_jmd() {
    add_filter('woocommerce_currency_symbol', function ($s, $c) { return $c === 'JMD' ? 'J$' : $s; }, 20, 2);
    add_filter('wc_get_price_decimals', function ($d) { return function_exists('get_woocommerce_currency') && get_woocommerce_currency() === 'JMD' ? 0 : $d; }, 20);
    add_filter('woocommerce_price_format', function ($f) { return function_exists('get_woocommerce_currency') && get_woocommerce_currency() === 'JMD' ? '%1$s%2$s' : $f; }, 20);
  }
  // One-time jobs, logged in an option so ?taje_polish_report=1 shows they ran.
  function taje_aplus_once($key, $fn) {
    add_action('init', function () use ($key, $fn) {
      if (get_option($key)) { return; }
      if (!add_option($key, 'running', '', 'no')) { return; }
      $log = call_user_func($fn);
      update_option($key, is_string($log) ? $log : wp_json_encode($log), false);
    }, 40);
  }
}

taje_aplus_jmd();

/* ---- Star ratings: draw real stars instead of the icon font's letters ("sssss") ---- */
add_action('wp_head', function () {
  echo '<style>.star-rating,.star-rating::before,.star-rating span::before{font-family:"Segoe UI Symbol","DejaVu Sans",system-ui,sans-serif!important}.star-rating{width:5.4em!important;letter-spacing:0!important}.star-rating::before{content:"\\2605\\2605\\2605\\2605\\2605"!important;color:#d9cfc0!important}.star-rating span::before{content:"\\2605\\2605\\2605\\2605\\2605"!important;color:#9a6f1e!important}</style>' . "\n";
}, 99);

/* ---- Prices: the imported list was about ten times real Kingston shop prices ---- */
taje_aplus_once('taje_au_prices_v1', function () {
  if (!function_exists('wc_get_products')) { return 'no woo'; }
  $log = array();
  foreach (wc_get_products(array('limit' => -1, 'status' => array('publish', 'private'))) as $p) {
    $ids = $p->is_type('variable') ? $p->get_children() : array($p->get_id());
    foreach ($ids as $vid) {
      $v = wc_get_product($vid);
      if (!$v) { continue; }
      $reg = (float) $v->get_regular_price();
      if ($reg < 50000) {
        // A 40ml bottle at J$26,200 also read high; bring it in line.
        if ($reg > 10000 && stripos($v->get_name(), '40ml') !== false) { $v->set_regular_price('6900'); $v->save(); $log[] = $vid . ':' . $reg . '>6900'; }
        continue;
      }
      $sale = (float) $v->get_sale_price();
      $nreg = round($reg / 10, -2);
      $v->set_regular_price((string) $nreg);
      if ($sale > 0) {
        $nsale = round($sale / 10, -2);
        // Keep sale discounts believable (no more than 40% off).
        if ($nsale < $nreg * 0.6) { $nsale = round($nreg * 0.75, -2); }
        $v->set_sale_price((string) $nsale);
      }
      $v->save();
      $log[] = $vid . ':' . $reg . '>' . $nreg;
    }
    if ($p->get_slug() === 'zxcvo') { $p->set_slug('lovely-cherie'); $p->save(); $log[] = 'slug lovely-cherie'; }
  }
  if (function_exists('wc_delete_product_transients')) { wc_delete_product_transients(); }
  return implode(' | ', $log);
});

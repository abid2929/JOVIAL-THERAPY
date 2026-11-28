<?php
// Separate order page: /order/?p=product-slug  (name, phone, address first; order then opens in WhatsApp)
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/order_form.php';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['p'] ?? '')));
$p = $slug ? jv_product($slug) : null; if ($p && empty($p['active'])) $p = null;
define('JV_NOINDEX', 1);
$GLOBALS['JV_CHECKOUT'] = 1; $GLOBALS['JV_SLUG'] = $p['slug'] ?? '';
jv_head('Order now | Jovial Therapy by Essha', 'Order Jovial Therapy products with Cash on Delivery all over Bangladesh.');
jv_header(true);
?>
<main class="checkout<?= $p ? ' lp' : '' ?>"<?php if ($p): ?> data-slug="<?= h($p['slug']) ?>" data-name="<?= h($p['name']) ?>" data-price="<?= (int)$p['price'] ?>"<?php endif; ?>>
  <div class="wrap"><a class="crumb top-back" href="<?= $p ? h(jv_url($p['slug'])) : jv_base() . '/shop/' ?>" onclick="if(history.length>1&&document.referrer){history.back();return false}"><svg viewBox="0 0 24 24"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg>Back</a></div>
  <?php jv_order_form($p, true); ?>
</main>
<?php jv_footer(true);

<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
$s = jv_settings(); $B = jv_base(); $ps = jv_products(true);
require_once __DIR__ . '/inc/seo.php';
$list = ['@context' => 'https://schema.org', '@type' => 'ItemList', 'itemListElement' => array_map(fn($i, $x) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => jv_abs(jv_url($x['slug'])) . '/', 'name' => $x['name']], array_keys(array_values($ps)), array_values($ps))];
jv_head('Shop Hair Oil, Hair Pack & Coconut Oil in Bangladesh | Jovial Therapy',
    'Buy Jovial Therapy Hair Oil, Herbal Hair Pack, Coconut Oil and the Hair Care Combo online in Bangladesh. হেয়ার অয়েল, হেয়ার প্যাক। Cash on Delivery all over Bangladesh. Call ' . $s['phone'], 'assets/img/banner.jpg', $B . '/shop/',
    [$list, jv_ld_crumbs([['Home', jv_site_url() . '/'], ['Shop', jv_site_url() . '/shop/']])]);
jv_header(false, true);
?>
<main class="shop-page">
<section class="shop-hero">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Our products</span><h1>Choose your hair care</h1><p class="muted">Tap a product to see details and order. Cash on Delivery all over Bangladesh.</p></div>
  </div>
</section>
<section class="sec pt0">
  <div class="wrap">
    <?php jv_product_cards($ps); ?>
  </div>
</section>
</main>
<?php jv_footer(true);

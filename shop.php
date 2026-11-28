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
    <div class="sec-head"><span class="eyebrow">Our products</span><h1>Choose your hair care</h1><p class="muted">Tap any product to see full details and order. Cash on Delivery all over Bangladesh.</p></div>
  </div>
</section>
<section class="sec pt0">
  <div class="wrap">
    <?php jv_product_cards($ps); ?>
  </div>
</section>
<section class="sec pt0">
  <div class="wrap feats">
    <div class="feat"><span class="f-ic">🌿</span><h3>Natural</h3><p>Oils and herbs from nature.</p></div>
    <div class="feat"><span class="f-ic">💵</span><h3>Cash on Delivery</h3><p>Pay when you get it.</p></div>
    <div class="feat"><span class="f-ic">🚚</span><h3>All Bangladesh</h3><p>Inside Dhaka <?= tk($s['ship_dhaka']) ?>, outside <?= tk($s['ship_outside']) ?>.</p></div>
    <div class="feat"><span class="f-ic">💬</span><h3>Need help?</h3><p>Call or WhatsApp <?= h($s['phone']) ?>.</p></div>
  </div>
</section>
</main>
<?php jv_footer();

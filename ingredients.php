<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
$s = jv_settings(); $B = jv_base(); $oil = jv_product('therapy-hair-oil');
require_once __DIR__ . '/inc/seo.php';
jv_head('Ingredients: 10 Organic Oils & 110 Herbs | Jovial Therapy Hair Oil',
    'What is inside Jovial Therapy Hair Oil: organic coconut, black seed, mint, onion, pure sesame, flaxseed and mustard oil with 110 organic herbs. হেয়ার অয়েলের উপাদান। Cash on Delivery all over Bangladesh.', $oil['image'] ?? 'assets/img/banner.jpg', $B . '/ingredients/',
    [jv_ld_crumbs([['Home', jv_site_url() . '/'], ['Ingredients', jv_site_url() . '/ingredients/']])]);
jv_header(false, true);
$cols = ['#f3e9d2', '#9a9a9a', '#5bbf6a', '#c2577a', '#e8c27a', '#b7864b', '#e6b422', '#3a9a46'];
?>
<main class="ing-page">
<section class="sec dark ing-hero">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow pink">What's inside</span><h1><?= jv_t('ing_title') ?></h1><p><?= jv_t('ing_text') ?></p></div>
    <div class="ing-grid ing-grid-page">
      <?php foreach (jv_tlines('ing_list') as $i => $gn): ?>
      <div class="ing"><span class="ing-dot" style="--c:<?= $cols[$i % 8] ?>"><svg viewBox="0 0 24 24"><path d="M12 21c-4-3-6-7-3-13 1-2 2-3 3-5 1 2 2 3 3 5 3 6 1 10-3 13z"/></svg></span><b><?= h($gn) ?></b></div>
      <?php endforeach; ?>
    </div>
    <?php if ($oil && $oil['active']): ?>
    <a class="ing-buy" href="<?= h(jv_url('therapy-hair-oil')) ?>"><?= jv_visual($oil) ?><span><small>All of this in one bottle</small><b><?= h($oil['name']) ?> · <?= h($oil['size']) ?></b><em><?= tk($oil['price']) ?></em></span><i class="btn btn-pink">See product</i></a>
    <?php endif; ?>
  </div>
</section>
</main>
<?php jv_footer(true);

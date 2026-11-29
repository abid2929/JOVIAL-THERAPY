<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/order_form.php';
require_once __DIR__ . '/inc/social.php';
$slug = preg_replace('/[^a-z0-9-]/', '', strtolower((string)($_GET['p'] ?? '')));
$p = $slug ? jv_product($slug) : null;
if (!$p || empty($p['active'])) { http_response_code(404); header('Location: ' . jv_base() . '/'); exit; }
$s = jv_settings(); $B = jv_base();
$benefits = jv_lines($p['benefits']); $ings = jv_lines($p['ingredients']); $howto = jv_lines($p['howto']);
$others = array_filter(jv_products(true), fn($x) => $x['slug'] !== $p['slug']);
require_once __DIR__ . '/inc/seo.php';
jv_head($p['name'] . ($p['size'] ? ' ' . $p['size'] : '') . ' Price in Bangladesh ৳' . (int)$p['price'] . ' | Jovial Therapy',
    $p['name'] . ' price in Bangladesh ৳' . (int)$p['price'] . '. ' . $p['tagline'] . '. ' . jv_bn_name($p['slug']) . ', দাম ' . jv_bn_num((int)$p['price']) . ' টাকা। Cash on Delivery all over Bangladesh. Call ' . $s['phone'],
    $p['image'] ?: 'assets/img/banner.jpg', jv_url($p['slug']) . '/',
    [jv_ld_product($p), jv_ld_crumbs([['Home', jv_site_url() . '/'], ['Shop', jv_site_url() . '/shop/'], [$p['name'], jv_abs(jv_url($p['slug'])) . '/']]), jv_ld_faq()]);
$GLOBALS['JV_SLUG'] = $p['slug'];
jv_header(true);
?>
<main class="lp" data-slug="<?= h($p['slug']) ?>" data-name="<?= h($p['name']) ?>" data-price="<?= (int)$p['price'] ?>">
<section class="lp-hero">
  <div class="wrap"><a class="crumb top-back" href="<?= $B ?>/shop/" onclick="try{var r=document.referrer;if(r&&new URL(r).host===location.host&&history.length>1){history.back();return false}}catch(e){}"><svg viewBox="0 0 24 24"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg>Back</a></div>
  <div class="wrap lp-hero-in">
    <div class="lp-vis"><?= jv_visual($p, 'big') ?><?php if ($p['badge']): ?><span class="badge"><?= h($p['badge']) ?></span><?php endif; ?></div>
    <div class="lp-info">
      <h1><?= h($p['name']) ?></h1>
      <?php if ($p['size']): ?><p class="lp-size"><?= h($p['size']) ?></p><?php endif; ?>
      <p class="bn lp-bn"><?= h(jv_bn_name($p['slug'])) ?> · দাম <?= jv_bn_num((int)$p['price']) ?> টাকা · সারা বাংলাদেশে ক্যাশ অন ডেলিভারি</p>
      <p class="lp-rate"><?= jv_stars() ?> <span><?= jv_t('lp_rate') ?></span></p>
      <div class="lp-price"><b><?= tk($p['price']) ?></b><?php if ((int)$p['old_price'] > (int)$p['price']): ?><s><?= tk($p['old_price']) ?></s><em>Save <?= tk($p['old_price'] - $p['price']) ?></em><?php endif; ?></div>
      <p class="lp-tag"><?= h($p['tagline']) ?></p>
      <p class="lp-desc"><?= nl2br(h($p['desc'])) ?></p>
      <?php if ($benefits): ?><ul class="ticks"><?php foreach (array_slice($benefits, 0, 4) as $b): ?><li><?= h($b) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <div class="cta-row">
        <a class="btn btn-pink btn-lg btn-order" href="<?= h(jv_order_url($p['slug'])) ?>"><?= jv_t('lp_btn') ?><span class="hide-sm"> · Cash on Delivery</span></a>
        <button type="button" class="btn btn-ghost btn-lg add-cart" data-add="<?= h($p['slug']) ?>"><?= jv_cart_icon() ?><span>Add to cart</span></button>
      </div>
      <div class="chips"><span>🚚 Dhaka <?= tk($s['ship_dhaka']) ?> · Outside <?= tk($s['ship_outside']) ?></span><span>💵 Pay on delivery</span><span>📞 <?= h($s['phone']) ?></span></div>
    </div>
  </div>
</section>

<?php if (!empty($s['lp_more'])): // extra sections, switch on in Admin > Settings ?>
<?php jv_video_section($p['slug']); ?>

<?php if ($ings): ?>
<section class="sec dark">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow pink"><?= $p['slug'] === 'hair-care-combo' ? "What's in the box" : "What's inside" ?></span><h2><?= $p['slug'] === 'hair-care-combo' ? 'Two products, one routine' : 'Made with natural ingredients' ?></h2></div>
    <div class="ing-grid wide">
      <?php foreach ($ings as $g): ?><div class="ing"><span class="ing-dot" style="--c:#3cb54a"><svg viewBox="0 0 24 24"><path d="M12 21c-4-3-6-7-3-13 1-2 2-3 3-5 1 2 2 3 3 5 3 6 1 10-3 13z"/></svg></span><b><?= h($g) ?></b></div><?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="sec">
  <div class="wrap two">
    <?php if ($benefits): ?>
    <div class="panel">
      <span class="eyebrow">Why you'll love it</span><h2>Benefits</h2>
      <ul class="ticks big"><?php foreach ($benefits as $b): ?><li><?= h($b) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
    <?php if ($howto): ?>
    <div class="panel soft">
      <span class="eyebrow">Simple steps</span><h2>How to use</h2>
      <ol class="howto"><?php foreach ($howto as $i => $st): ?><li><span><?= $i + 1 ?></span><p><?= h($st) ?></p></li><?php endforeach; ?></ol>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="sec pt0">
  <div class="wrap feats">
    <?php $fic = ['🌿', '💵', '🚚', '⭐']; foreach (jv_tpairs('lp_feats') as $i => $f): ?><div class="feat"><span class="f-ic"><?= $fic[$i % 4] ?></span><h3><?= h($f[0]) ?></h3><p><?= h($f[1]) ?></p></div><?php endforeach; ?>
  </div>
</section>

<?php jv_reviews_section($p['slug']); ?>


<?php if ($others): ?>
<section class="sec">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">You may also like</span><h2>More from Jovial</h2></div>
    <div class="grid3">
      <?php foreach ($others as $o): ?>
      <a class="mini" href="<?= h(jv_url($o['slug'])) ?>"><?= jv_visual($o) ?><span><b><?= h($o['name']) ?></b><small><?= h($o['size']) ?></small><em><?= tk($o['price']) ?></em></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="sec soft">
  <div class="wrap narrow">
    <div class="sec-head"><span class="eyebrow">Questions</span><h2>Frequently asked</h2></div>
    <?php include __DIR__ . '/inc/faq.php'; ?>
    <div class="center back-all"><a class="btn btn-ghost btn-lg" href="<?= $B ?>/shop/"><svg viewBox="0 0 24 24"><path d="M15.4 5.4 14 4l-8 8 8 8 1.4-1.4L8.8 12z"/></svg>Back to all products</a></div>
    <p class="tiny muted center disclaimer"><?= jv_t('disclaimer') ?></p>
  </div>
</section>
<?php else: ?>
<p class="tiny muted center disclaimer lp-disc"><?= jv_t('disclaimer') ?></p>
<?php endif; ?>
</main>
<div class="sticky-buy">
  <div><small><?= h($p['name']) ?></small><b><?= tk($p['price']) ?></b></div>
  <button type="button" class="btn btn-ghost sb-cart add-cart" data-add="<?= h($p['slug']) ?>" aria-label="Add to cart"><?= jv_cart_icon() ?></button>
  <a class="btn btn-pink" href="<?= h(jv_order_url($p['slug'])) ?>"><?= jv_t('lp_btn') ?></a>
</div>
<?php jv_footer();

<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/order_form.php';
require_once __DIR__ . '/inc/social.php';
$s = jv_settings(); $B = jv_base(); $ps = jv_products(true);
$oil = jv_product('therapy-hair-oil');
require_once __DIR__ . '/inc/seo.php';
jv_head('Jovial Therapy by Essha | Herbal Hair Oil for Hair Fall in Bangladesh',
    'Jovial Therapy Hair Oil ৳' . (int)($oil['price'] ?? 600) . ', Herbal Hair Pack and Coconut Oil. Natural herbal hair care for hair fall (চুল পড়া) in Bangladesh. Cash on Delivery all over Bangladesh. Call ' . $s['phone'], 'assets/img/banner.jpg', $B . '/', [jv_ld_org(), jv_ld_faq()]);
jv_header();
?>
<main>
<section class="hero">
  <div class="wrap hero-in">
    <div class="hero-txt">
      <span class="eyebrow"><?= jv_t('hero_eyebrow') ?></span>
      <h1><?= jv_t('hero_title') ?></h1>
      <p class="lead"><?= jv_t('hero_lead') ?></p>
      <p class="bn hero-bn"><?= jv_t('hero_bn') ?></p>
      <div class="cta-row">
        <a class="btn btn-pink btn-lg" href="<?= $B ?>/shop/"><?= jv_t('hero_btn1') ?></a>
        <a class="btn btn-wa btn-lg" href="<?= h(jv_wa('Hi Jovial Therapy, I want to order.')) ?>" target="_blank" rel="noopener"><?= jv_wa_icon() ?><?= jv_t('hero_btn2') ?></a>
      </div>
      <ul class="trust">
        <li><b><?= h($s['followers']) ?></b><span>Facebook followers</span></li>
        <li><b><?= jv_t('trust2_big') ?></b><span><?= jv_t('trust2_small') ?></span></li>
        <li><b>COD</b><span>all over Bangladesh</span></li>
      </ul>
    </div>
    <div class="hero-vis">
      <div class="arch"><img<?= jv_img_style(['img_pos' => $s['hero_pos']]) ?> src="<?= h(jv_img($s['hero_image'] ?: ($oil['image'] ?? 'assets/img/hair-oil.jpg'))) ?>" alt="Jovial Therapy Hair Oil" width="840" height="792" fetchpriority="high"><span class="ribbon">Jovial Therapy <i>by Essha</i></span></div>
      <a class="float-card fc1" href="<?= h(jv_url('therapy-hair-oil')) ?>"><small>Therapy Hair Oil</small><b><?= tk($oil['price'] ?? 600) ?></b><span><?= h($oil['size'] ?? '') ?></span></a>
      <div class="float-card fc2"><span class="dot"></span><?= jv_t('hero_badge') ?></div>
    </div>
  </div>
</section>

<section class="marquee" aria-hidden="true"><div class="mq"><?php $ingl = jv_tlines('ing_list'); for ($i = 0; $i < 2; $i++) foreach ($ingl as $g): ?><span><?= h($g) ?></span><i>✿</i><?php endforeach; ?></div></section>

<section class="sec" id="products">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Our products</span><h2><?= jv_t('products_title') ?></h2><p class="muted"><?= jv_t('products_sub') ?></p></div>
    <?php jv_product_cards($ps); ?>
  </div>
</section>

<?php jv_video_section(); ?>

<section class="sec dark" id="ingredients">
  <div class="wrap ing-wrap">
    <div class="sec-head left"><span class="eyebrow pink">What's inside</span><h2><?= jv_t('ing_title') ?></h2><p><?= jv_t('ing_text') ?></p>
      <a class="btn btn-green" href="<?= h(jv_url('therapy-hair-oil')) ?>">See Therapy Hair Oil</a></div>
    <div class="ing-grid">
      <?php $cols = ['#f3e9d2', '#9a9a9a', '#5bbf6a', '#c2577a', '#e8c27a', '#b7864b', '#e6b422', '#3a9a46']; foreach (jv_tlines('ing_list') as $i => $gn): $g = [$gn, $cols[$i % 8]]; ?>
      <div class="ing"><span class="ing-dot" style="--c:<?= $g[1] ?>"><svg viewBox="0 0 24 24"><path d="M12 21c-4-3-6-7-3-13 1-2 2-3 3-5 1 2 2 3 3 5 3 6 1 10-3 13z"/></svg></span><b><?= h($g[0]) ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap feats">
    <?php $fic = ['🌿', '🚚', '💵', '💬']; foreach (jv_tpairs('feats') as $i => $f): ?><div class="feat"><span class="f-ic"><?= $fic[$i % 4] ?></span><h3><?= h($f[0]) ?></h3><p><?= h($f[1]) ?></p></div><?php endforeach; ?>
  </div>
</section>

<?php $combo = jv_product('hair-care-combo'); if ($combo && $combo['active']): ?>
<section class="sec pt0">
  <div class="wrap">
    <a class="promo" href="<?= h(jv_url('hair-care-combo')) ?>">
      <div class="promo-txt"><span class="eyebrow">Complete routine</span><h2><?= jv_t('combo_title') ?></h2><p><?= jv_t('combo_text') ?></p><span class="btn btn-pink">Get the combo · <?= tk($combo['price']) ?></span></div>
      <div class="promo-vis"><?= jv_visual($combo) ?></div>
    </a>
  </div>
</section>
<?php endif; ?>

<section class="sec soft" id="how">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Easy ordering</span><h2>How to order</h2></div>
    <div class="steps">
      <?php foreach (jv_tpairs('steps') as $i => $f): ?><div class="step"><span><?= $i + 1 ?></span><h3><?= h($f[0]) ?></h3><p><?= h($f[1]) ?></p></div><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap fb-proof">
    <div class="fbp-score"><b><?= jv_t('fb_pct') ?></b><span><?= jv_t('fb_line') ?></span><small><?= jv_t('fb_small') ?></small></div>
    <div class="fbp-txt"><h2><?= jv_t('fb_title') ?></h2><p class="muted"><?= jv_t('fb_text') ?></p>
      <a class="btn btn-ghost" href="<?= h($s['facebook']) ?>" target="_blank" rel="noopener">Read reviews on Facebook</a></div>
  </div>
</section>

<?php jv_reviews_section(); ?>

<?php jv_order_form(null); ?>

<section class="sec" id="faq">
  <div class="wrap narrow">
    <div class="sec-head"><span class="eyebrow">Questions</span><h2>Frequently asked</h2></div>
    <?php include __DIR__ . '/inc/faq.php'; ?>
  </div>
</section>
</main>
<?php jv_admin_pill('p=texts', 'Edit page text / লেখা এডিট'); jv_footer();

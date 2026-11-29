<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
$s = jv_settings(); $B = jv_base();
require_once __DIR__ . '/inc/seo.php';
jv_head('How to Order | Cash on Delivery all over Bangladesh | Jovial Therapy',
    'How to order Jovial Therapy hair care: choose a product, write your name, phone and address, send the order on WhatsApp and pay cash on delivery. ঢাকার ভিতরে ৳' . (int)$s['ship_dhaka'] . ', বাইরে ৳' . (int)$s['ship_outside'] . '।', 'assets/img/banner.jpg', $B . '/how-to-order/',
    [jv_ld_crumbs([['Home', jv_site_url() . '/'], ['How to order', jv_site_url() . '/how-to-order/']])]);
jv_header(false, true);
?>
<main class="how-page">
<section class="sec soft how-hero">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Easy ordering</span><h1>How to order</h1><p class="muted"><?= L('Cash on Delivery all over Bangladesh · <span class="bn">সারা বাংলাদেশে ক্যাশ অন ডেলিভারি</span>', 'সারা বাংলাদেশে Cash on Delivery') ?></p></div>
    <div class="steps">
      <?php foreach (jv_tpairs('steps') as $i => $f): ?><div class="step"><span><?= $i + 1 ?></span><h3><?= h($f[0]) ?></h3><p><?= h($f[1]) ?></p></div><?php endforeach; ?>
    </div>
    <div class="how-info">
      <div><b>🚚 Delivery charge</b><span>Inside Dhaka <?= tk($s['ship_dhaka']) ?> · Outside Dhaka <?= tk($s['ship_outside']) ?></span></div>
      <div><b>💵 Pay on delivery</b><span>No advance payment. Pay cash when you get the parcel.</span></div>
      <div><b>📞 Need help?</b><span><a href="<?= h(jv_tel()) ?>"><?= h($s['phone']) ?></a></span></div>
    </div>
    <div class="center"><a class="btn btn-pink btn-lg" href="<?= $B ?>/shop/">Shop products</a></div>
  </div>
</section>
</main>
<?php jv_footer(true);

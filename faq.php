<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
$s = jv_settings(); $B = jv_base();
require_once __DIR__ . '/inc/seo.php';
jv_head('FAQ: Questions about Jovial Therapy Hair Oil | Cash on Delivery',
    'Answers about Jovial Therapy Hair Oil, Herbal Hair Pack and Coconut Oil: how to use, results, delivery and Cash on Delivery all over Bangladesh. সাধারণ প্রশ্ন ও উত্তর।', 'assets/img/banner.jpg', $B . '/faq/',
    [jv_ld_faq(), jv_ld_crumbs([['Home', jv_site_url() . '/'], ['FAQ', jv_site_url() . '/faq/']])]);
jv_header(false, true);
?>
<main class="faq-page">
<section class="sec soft how-hero">
  <div class="wrap narrow">
    <div class="sec-head"><span class="eyebrow">Questions</span><h1>Frequently asked</h1><p class="muted"><?= L('Still have a question? Call', 'আরও প্রশ্ন থাকলে কল করুন') ?> <a href="<?= h(jv_tel()) ?>"><?= h($s['phone']) ?></a><?= L(' · <span class="bn">যেকোনো প্রশ্নে কল করুন</span>', '') ?></p></div>
    <?php include __DIR__ . '/inc/faq.php'; ?>
    <div class="center" style="margin-top:28px"><a class="btn btn-pink btn-lg" href="<?= $B ?>/shop/">Shop products</a></div>
  </div>
</section>
</main>
<?php jv_footer(true);

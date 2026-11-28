<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
require_once __DIR__ . '/inc/order_form.php';
$s = jv_settings(); $B = jv_base(); $ps = jv_products(true);
$oil = jv_product('therapy-hair-oil');
jv_head('Jovial Therapy by Essha | Natural Herbal Hair Care in Bangladesh',
    'Jovial Therapy Hair Oil, Herbal Hair Pack and Coconut Oil. Natural herbal hair care for hair fall. Cash on Delivery all over Bangladesh. Call ' . $s['phone'], 'assets/img/banner.jpg', $B . '/');
jv_header();
?>
<main>
<section class="hero">
  <div class="wrap hero-in">
    <div class="hero-txt">
      <span class="eyebrow">🌿 Natural herbal hair care</span>
      <h1>Your answer to <em>hair fall</em>, the natural way</h1>
      <p class="lead">Organic coconut, black seed, mint, onion, pure sesame, flaxseed and mustard oil, with 10 types of organic oil and 110 other organic herbs, in one bottle.</p>
      <div class="cta-row">
        <a class="btn btn-pink btn-lg" href="#products">Shop products</a>
        <a class="btn btn-wa btn-lg" href="<?= h(jv_wa('Hi Jovial Therapy, I want to order.')) ?>" target="_blank" rel="noopener"><?= jv_wa_icon() ?>Order on WhatsApp</a>
      </div>
      <ul class="trust">
        <li><b><?= h($s['followers']) ?></b><span>Facebook followers</span></li>
        <li><b>96%</b><span>recommend us</span></li>
        <li><b>COD</b><span>all over Bangladesh</span></li>
      </ul>
    </div>
    <div class="hero-vis">
      <div class="arch"><img src="<?= h(jv_img($oil['image'] ?? 'assets/img/hair-oil.jpg')) ?>" alt="Jovial Therapy Hair Oil" width="840" height="792" fetchpriority="high"><span class="ribbon">Jovial Therapy <i>by Essha</i></span></div>
      <a class="float-card fc1" href="<?= h(jv_url('therapy-hair-oil')) ?>"><small>Therapy Hair Oil</small><b><?= tk($oil['price'] ?? 600) ?></b><span><?= h($oil['size'] ?? '') ?></span></a>
      <div class="float-card fc2"><span class="dot"></span>100% natural ingredients</div>
    </div>
  </div>
</section>

<section class="marquee" aria-hidden="true"><div class="mq"><?php for ($i = 0; $i < 2; $i++): ?><span>Coconut oil</span><i>✿</i><span>Black seed</span><i>✿</i><span>Mint</span><i>✿</i><span>Onion</span><i>✿</i><span>Pure sesame</span><i>✿</i><span>Flaxseed</span><i>✿</i><span>Mustard oil</span><i>✿</i><span>110 organic herbs</span><i>✿</i><?php endfor; ?></div></section>

<section class="sec" id="products">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Our products</span><h2>Choose your hair care</h2><p class="muted">Tap any product to see full details and order.</p></div>
    <div class="grid4">
      <?php foreach ($ps as $p): ?>
      <article class="card">
        <a href="<?= h(jv_url($p['slug'])) ?>" class="card-vis"><?= jv_visual($p) ?><?php if ($p['badge']): ?><span class="badge"><?= h($p['badge']) ?></span><?php endif; ?></a>
        <div class="card-body">
          <h3><a href="<?= h(jv_url($p['slug'])) ?>"><?= h($p['name']) ?></a></h3>
          <p class="card-size"><?= h($p['size']) ?></p>
          <p class="card-tag"><?= h($p['tagline']) ?></p>
          <div class="card-price"><b><?= tk($p['price']) ?></b><?php if ((int)$p['old_price'] > (int)$p['price']): ?><s><?= tk($p['old_price']) ?></s><?php endif; ?></div>
          <div class="card-btns">
            <a class="btn btn-pink btn-sm" href="<?= h(jv_url($p['slug'])) ?>#order">Order now</a>
            <a class="btn btn-ghost btn-sm" href="<?= h(jv_url($p['slug'])) ?>">Details</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec dark" id="ingredients">
  <div class="wrap ing-wrap">
    <div class="sec-head left"><span class="eyebrow pink">What's inside</span><h2>Oils and herbs your hair will love</h2><p>Every bottle of Therapy Hair Oil is a blend of natural oils and organic herbs. No shortcuts.</p>
      <a class="btn btn-green" href="<?= h(jv_url('therapy-hair-oil')) ?>">See Therapy Hair Oil</a></div>
    <div class="ing-grid">
      <?php foreach ([['Coconut oil', '#f3e9d2'], ['Black seed oil', '#9a9a9a'], ['Mint oil', '#5bbf6a'], ['Onion oil', '#c2577a'], ['Pure sesame oil', '#e8c27a'], ['Flaxseed oil', '#b7864b'], ['Mustard oil', '#e6b422'], ['110 organic herbs', '#3a9a46']] as $i => $g): ?>
      <div class="ing"><span class="ing-dot" style="--c:<?= $g[1] ?>"><svg viewBox="0 0 24 24"><path d="M12 21c-4-3-6-7-3-13 1-2 2-3 3-5 1 2 2 3 3 5 3 6 1 10-3 13z"/></svg></span><b><?= h($g[0]) ?></b></div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap feats">
    <div class="feat"><span class="f-ic">🌿</span><h3>Natural ingredients</h3><p>Oils and herbs from nature, blended with care.</p></div>
    <div class="feat"><span class="f-ic">🚚</span><h3>Delivery all over BD</h3><p>Inside Dhaka <?= tk($s['ship_dhaka']) ?>, outside Dhaka <?= tk($s['ship_outside']) ?>.</p></div>
    <div class="feat"><span class="f-ic">💵</span><h3>Cash on Delivery</h3><p>Check your parcel, then pay. No advance needed.</p></div>
    <div class="feat"><span class="f-ic">💬</span><h3>Real support</h3><p>Call or WhatsApp us anytime at <?= h($s['phone']) ?>.</p></div>
  </div>
</section>

<?php $combo = jv_product('hair-care-combo'); if ($combo && $combo['active']): ?>
<section class="sec pt0">
  <div class="wrap">
    <a class="promo" href="<?= h(jv_url('hair-care-combo')) ?>">
      <div class="promo-txt"><span class="eyebrow">Complete routine</span><h2>Hair Oil + Hair Pack Combo</h2><p>Oil 2 to 3 times a week, pack once a week. Get both in one order.</p><span class="btn btn-pink">Get the combo · <?= tk($combo['price']) ?></span></div>
      <div class="promo-vis"><?= jv_visual($combo) ?></div>
    </a>
  </div>
</section>
<?php endif; ?>

<section class="sec soft" id="how">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Easy ordering</span><h2>How to order</h2></div>
    <div class="steps">
      <div class="step"><span>1</span><h3>Choose a product</h3><p>Open any product page and tap "Order now".</p></div>
      <div class="step"><span>2</span><h3>Give your address</h3><p>Name, phone and address. That's all.</p></div>
      <div class="step"><span>3</span><h3>We call to confirm</h3><p>Our team calls you to confirm the order.</p></div>
      <div class="step"><span>4</span><h3>Pay on delivery</h3><p>Receive your parcel and pay cash.</p></div>
    </div>
  </div>
</section>

<section class="sec">
  <div class="wrap fb-proof">
    <div class="fbp-score"><b>96%</b><span>of people recommend<br>Jovial Therapy on Facebook</span><small>Based on 49 Facebook reviews</small></div>
    <div class="fbp-txt"><h2>Trusted by a big family</h2><p class="muted"><?= h($s['followers']) ?> people follow Jovial Therapy by Essha on Facebook. Read real reviews and see real results on our page.</p>
      <a class="btn btn-ghost" href="<?= h($s['facebook']) ?>" target="_blank" rel="noopener">Read reviews on Facebook</a></div>
  </div>
</section>

<?php jv_order_form(null); ?>

<section class="sec" id="faq">
  <div class="wrap narrow">
    <div class="sec-head"><span class="eyebrow">Questions</span><h2>Frequently asked</h2></div>
    <?php include __DIR__ . '/inc/faq.php'; ?>
  </div>
</section>
</main>
<?php jv_footer();

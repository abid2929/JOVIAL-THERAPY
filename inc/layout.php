<?php
function jv_head(string $title, string $desc, string $img = '', string $canon = '', array $ld = []): void {
    jv_is_admin(); // read admin login before any output
    ob_start(jv_bn() ? 'jv_bn_page' : 'jv_en_page');
    require_once __DIR__ . '/seo.php';
    $s = jv_settings(); $B = jv_base(); $site = jv_site_url();
    $img = $img ?: 'assets/img/banner.jpg';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    $abs = $host ? $scheme . '://' . $host : '';
    ?><!doctype html>
<html lang="<?= jv_bn() ? 'bn-BD' : 'en-BD' ?>"<?= jv_bn() ? ' class="lang-bn"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<meta name="theme-color" content="#1b1a1c">
<link rel="icon" type="image/png" href="<?= $B ?>/assets/img/favicon.png">
<link rel="apple-touch-icon" href="<?= $B ?>/assets/img/logo-192.png">
<?php $canonUrl = $canon ? jv_abs($canon) : ''; if ($canonUrl && $site): ?><link rel="canonical" href="<?= h($canonUrl) ?>">
<meta property="og:url" content="<?= h($canonUrl) ?>"><?php endif; ?>
<meta name="robots" content="<?= defined('JV_NOINDEX') ? 'noindex,follow' : 'index,follow,max-image-preview:large' ?>">
<meta name="geo.region" content="BD-13"><meta name="geo.placename" content="Dhaka, Bangladesh"><meta name="geo.position" content="23.8103;90.4125"><meta name="ICBM" content="23.8103, 90.4125">
<meta property="og:locale" content="en_US"><meta property="og:locale:alternate" content="bn_BD">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= h($s['brand']) ?>">
<meta property="og:title" content="<?= h($title) ?>">
<meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:image" content="<?= h($site ? jv_abs(jv_img($img)) : jv_img($img)) ?>">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?= h($title) ?>"><meta name="twitter:description" content="<?= h($desc) ?>">
<?php foreach ($ld as $j): ?><script type="application/ld+json"><?= json_encode($j, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?></script>
<?php endforeach; ?>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&family=Poppins:wght@400;500;600;700&family=Noto+Sans+Bengali:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= $B ?>/assets/css/site.css?v=<?= jv_asset_v("assets/css/site.css") ?>">
<?php if (!empty($s['fb_domain_verify'])): ?><meta name="facebook-domain-verification" content="<?= h($s['fb_domain_verify']) ?>">
<?php endif; if (!empty($s['gsc_verify'])): ?><meta name="google-site-verification" content="<?= h($s['gsc_verify']) ?>">
<?php endif; if (!empty($s['ga4_id']) && preg_match('/^G-[A-Z0-9]+$/', $s['ga4_id'])): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= h($s['ga4_id']) ?>"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= h($s['ga4_id']) ?>');</script>
<?php endif; ?>
<?php if (!empty($s['fb_pixel'])): $px = preg_replace('/\D/', '', $s['fb_pixel']); ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= $px ?>');fbq('track','PageView');</script>
<?php endif; ?>
<script>window.JV={bn:<?= jv_bn() ? 'true' : 'false' ?>,demo:<?= defined('JV_DEMO') ? 'true' : 'false' ?>,base:<?= json_encode($B) ?>,ship:{dhaka:<?= (int)$s['ship_dhaka'] ?>,outside:<?= (int)$s['ship_outside'] ?>},order:<?= json_encode(jv_order_url()) ?>,products:<?= json_encode(array_values(array_map(fn($x) => ['slug' => $x['slug'], 'name' => $x['name'], 'size' => $x['size'], 'price' => (int)$x['price'], 'img' => $x['image'] ? jv_img($x['image']) : ''], jv_products(true))), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>};</script>
</head>
<body>
<?php }

function jv_header(bool $landing = false, bool $shop = false): void {
    $s = jv_settings(); $B = jv_base(); ?>
<header class="hdr<?= $landing ? ' hdr-lp' : '' ?>">
  <div class="wrap hdr-in">
    <a class="brand" href="<?= $B ?>/" aria-label="Jovial Therapy home">
      <img src="<?= $B ?>/assets/img/logo-round.png" alt="Jovial Therapy by Essha" width="46" height="46">
      <span><b>Jovial</b><i>Therapy by Essha</i></span>
    </a>
    <?php if (!$landing): ?>
    <nav class="nav" id="nav">
      <a href="<?= $B ?>/">Home</a>
      <a href="<?= $B ?>/shop/">Shop</a>
      <a href="<?= $B ?>/ingredients/">Ingredients</a>
      <a href="<?= $B ?>/how-to-order/">How to order</a>
      <a href="<?= $B ?>/faq/">FAQ</a>
      <?php if (!defined('JV_DEMO')): ?><a class="nav-lang" href="<?= h(jv_lang_url(jv_bn() ? 'en' : 'bn')) ?>">🌐 <?= jv_bn() ? 'English' : 'বাংলা' ?></a><?php endif; ?>
    </nav>
    <?php endif; ?>
    <div class="hdr-act">
      <?php if (!defined('JV_DEMO')): ?><a class="lang-btn<?= jv_bn() ? '' : ' lb-bn' ?>" href="<?= h(jv_lang_url(jv_bn() ? 'en' : 'bn')) ?>" hreflang="<?= jv_bn() ? 'en' : 'bn' ?>" aria-label="<?= jv_bn() ? 'Switch to English' : 'বাংলায় দেখুন' ?>"><?= jv_bn() ? 'EN' : 'বাংলা' ?></a><?php endif; ?>
      <?php if (empty($GLOBALS['JV_CHECKOUT'])): ?><button type="button" class="cart-btn" data-open-cart aria-label="Cart"><?= jv_cart_icon() ?><em class="cart-n" hidden>0</em></button><?php endif; ?>
      <a class="btn-call" href="<?= h(jv_tel()) ?>" aria-label="Call us"><svg viewBox="0 0 24 24"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg><span><?= h($s['phone']) ?></span></a>
      <?php if ($landing): ?><a class="btn-home" href="<?= $B ?>/" aria-label="Home"><svg viewBox="0 0 24 24"><path d="M12 3 2 11.5h3V21h5.5v-6h3v6H19v-9.5h3z"/></svg><span>Home</span></a><?php if (empty($GLOBALS['JV_CHECKOUT'])): ?><a class="btn btn-pink btn-sm" href="<?= h(jv_order_url($GLOBALS['JV_SLUG'] ?? '')) ?>">Order now</a><?php endif; ?><?php else: ?>
      <?php if ($shop): ?><a class="btn-home show-sm" href="<?= $B ?>/" aria-label="Home"><svg viewBox="0 0 24 24"><path d="M12 3 2 11.5h3V21h5.5v-6h3v6H19v-9.5h3z"/></svg><span>Home</span></a><?php else: ?><a class="btn btn-pink btn-sm show-sm shop-now" href="<?= $B ?>/shop/"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7V6a5 5 0 0 1 10 0v1h3l-1 14H5L4 7zm2 0h6V6a3 3 0 0 0-6 0z"/></svg>Shop<span class="sn-now"> now</span></a><?php endif; ?>
      <button class="menu-btn" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')"><i></i><i></i><i></i></button><?php endif; ?>
    </div>
  </div>
</header>
<?php }

function jv_product_cards(array $ps): void { ?>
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
            <a class="btn btn-pink btn-sm" href="<?= h(jv_order_url($p['slug'])) ?>">Order now</a>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
<?php }

function jv_footer(bool $slim = true): void {
    $s = jv_settings(); $B = jv_base(); $ps = jv_products(true); ?>
<?php if (empty($GLOBALS['JV_CHECKOUT'])): ?>
<div class="cart-dim" data-close-cart hidden></div>
<aside class="cart-dr" id="cartDr" aria-label="Your cart" aria-hidden="true">
  <div class="cd-head"><b><?= L('Your cart <small class="bn">আপনার কার্ট</small>', 'আপনার কার্ট') ?></b><button type="button" class="cd-x" data-close-cart aria-label="Close">×</button></div>
  <div class="cd-added" id="cdAdded" hidden>✓ <span></span></div>
  <div class="cd-list" id="cdList"></div>
  <div class="cd-empty" id="cdEmpty"><?= jv_cart_icon() ?><p>Your cart is empty. / কার্ট খালি।</p><a class="btn btn-pink" href="<?= $B ?>/shop/">Shop products</a></div>
  <div class="cd-foot" id="cdFoot"><div class="cd-sub"><span>Subtotal</span><b id="cdSub">৳0</b></div><small class="muted">Delivery charge is added on the next page.</small>
    <a class="btn btn-pink btn-block btn-lg" id="cdGo" href="<?= h(jv_order_url()) ?>?cart=1">Order now · Checkout</a>
    <button type="button" class="btn btn-ghost btn-block" data-close-cart>Continue shopping</button></div>
</aside>
<div class="cart-toast" id="cartToast" role="status"></div>
<?php endif; ?>
<footer class="ftr<?= $slim ? ' ftr-slim' : '' ?>">
  <?php if (!$slim): ?>
  <div class="wrap ftr-grid">
    <div>
      <a class="brand brand-lg" href="<?= $B ?>/"><img src="<?= $B ?>/assets/img/logo-round.png" alt="" width="56" height="56"><span><b>Jovial</b><i>Therapy by Essha</i></span></a>
      <p class="muted"><?= jv_t('ftr_about') ?></p>
      <p class="bn ftr-bn"><?= jv_t('ftr_bn') ?></p>
      <div class="social">
        <a href="<?= h($s['facebook']) ?>" target="_blank" rel="noopener" aria-label="Facebook"><svg viewBox="0 0 24 24"><path d="M14 8V6.5c0-.7.5-1 1-1h2V2h-3c-2.8 0-4 2-4 4.3V8H8v3.5h2V22h4V11.5h2.7L17 8z"/></svg></a>
        <a href="<?= h($s['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><svg viewBox="0 0 24 24"><path d="M12 7a5 5 0 1 0 0 10 5 5 0 0 0 0-10zm0 8.2a3.2 3.2 0 1 1 0-6.4 3.2 3.2 0 0 1 0 6.4zM17.3 5.5a1.2 1.2 0 1 0 0 2.4 1.2 1.2 0 0 0 0-2.4zM21.9 7.1c-.1-1.6-.4-3-1.6-4.2S17.7 1.3 16.1 1.2C14.4 1.1 9.6 1.1 7.9 1.2 6.3 1.3 4.9 1.6 3.7 2.8S2.1 5.5 2 7.1c-.1 1.7-.1 6.5 0 8.2.1 1.6.4 3 1.6 4.2s2.6 1.5 4.2 1.6c1.7.1 6.5.1 8.2 0 1.6-.1 3-.4 4.2-1.6s1.5-2.6 1.6-4.2c.1-1.7.1-6.5 0-8.2zM19.8 17.6a3.3 3.3 0 0 1-1.9 1.9c-1.3.5-4.4.4-5.9.4s-4.6.1-5.9-.4a3.3 3.3 0 0 1-1.9-1.9c-.5-1.3-.4-4.4-.4-5.9s-.1-4.6.4-5.9a3.3 3.3 0 0 1 1.9-1.9C7.4 3.4 10.5 3.5 12 3.5s4.6-.1 5.9.4a3.3 3.3 0 0 1 1.9 1.9c.5 1.3.4 4.4.4 5.9s.1 4.6-.4 5.9z"/></svg></a>
        <a href="<?= h(jv_wa('Hi Jovial Therapy, I want to order.')) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15l-1.4 5 5.1-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2s.2-1.1.2-1.2-.2-.2-.5-.3z"/></svg></a>
      </div>
    </div>
    <div>
      <h4>Products</h4>
      <?php foreach ($ps as $p): ?><a href="<?= h(jv_url($p['slug'])) ?>"><?= h($p['name']) ?></a><?php endforeach; ?>
    </div>
    <div>
      <h4>Contact</h4>
      <a href="<?= h(jv_tel()) ?>">📞 <?= h($s['phone']) ?></a>
      <a href="<?= h(jv_wa()) ?>" target="_blank" rel="noopener">💬 WhatsApp</a>
      <a href="<?= h($s['facebook']) ?>" target="_blank" rel="noopener">fb.com/Jovialtherapybyessha</a>
      <span class="muted">📍 <?= jv_t('ftr_place') ?></span>
    </div>
    <div>
      <h4>Delivery</h4>
      <span class="muted">Inside Dhaka: <?= tk($s['ship_dhaka']) ?></span>
      <span class="muted">Outside Dhaka: <?= tk($s['ship_outside']) ?></span>
      <span class="muted">Cash on Delivery</span>
    </div>
  </div>
  <?php endif; ?>
  <div class="wrap copy">
    <div class="copy-line">© <?= date('Y') ?> <?= h($s['brand']) ?>. All rights reserved.</div>
    <div class="sig"><span class="sg-lbl">Designed &amp; developed by</span><span class="sg-names">
      <a href="https://www.linkedin.com/in/abid-islam-a926ab2b5/" target="_blank" rel="noopener"><span class="sg-i sg-li"><svg viewBox="0 0 24 24"><path fill="#fff" d="M4.98 3.5a2.5 2.5 0 1 1 0 5 2.5 2.5 0 0 1 0-5zM3 9h4v12H3zM9 9h3.8v1.7h.1c.5-1 1.8-2 3.7-2 4 0 4.7 2.6 4.7 6V21h-4v-5.6c0-1.3 0-3-1.9-3s-2.1 1.4-2.1 2.9V21H9z"/></svg></span><b>Abid Islam</b></a>
      <a href="https://boostnixmedia.com/" target="_blank" rel="noopener"><span class="sg-i sg-bx">B</span><b>Boostnix Media</b></a></span>
    </div>
  </div>
</footer>
<div class="wa-pop" id="waPop">
  <div class="wa-card" role="dialog" aria-label="Chat on WhatsApp">
    <div class="wa-head"><img src="<?= $B ?>/assets/img/logo-round.png" alt="" width="40" height="40"><span><b>Jovial Therapy</b><small><i></i>We reply on WhatsApp</small></span><button type="button" class="wa-x" aria-label="Close" onclick="document.getElementById('waPop').classList.remove('open')">×</button></div>
    <div class="wa-body"><div class="wa-bubble">Hi! 👋 How can we help you today?</div></div>
    <div class="wa-opts">
      <a href="<?= h(jv_wa('Hi, I want to order Therapy Hair Oil.')) ?>" target="_blank" rel="noopener">🛒 I want to order</a>
      <a href="<?= h(jv_wa('Hi, I have a question about your hair care products.')) ?>" target="_blank" rel="noopener">💬 I have a question</a>
      <a href="<?= h(jv_wa('Hi, I want to know about delivery.')) ?>" target="_blank" rel="noopener">🚚 Delivery info</a>
    </div>
    <a class="wa-go" href="<?= h(jv_wa('Hi Jovial Therapy!')) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15l-1.4 5 5.1-1.3A10 10 0 1 0 12 2z" fill="#fff"/></svg>Start chat</a>
  </div>
  <button type="button" class="wa-float" aria-label="Chat on WhatsApp" onclick="document.getElementById('waPop').classList.toggle('open')"><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.6 15l-1.4 5 5.1-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2s.2-1.1.2-1.2-.2-.2-.5-.3z" fill="#fff"/></svg><span class="wa-ping"></span></button>
</div>
<script src="<?= $B ?>/assets/js/site.js?v=<?= jv_asset_v("assets/js/site.js") ?>" defer></script>
</body>
</html>
<?php }

function jv_stars(): string { return '<span class="stars" aria-label="5 stars">★★★★★</span>'; }
// Small "Edit" pill shown only to a logged-in admin (never to customers).
function jv_is_admin(): bool {
    static $r = null; if ($r !== null) return $r; $r = false;
    if (defined('JV_DEMO') || session_status() === PHP_SESSION_DISABLED || empty($_COOKIE['jvadmin'])) return false;
    if (session_status() !== PHP_SESSION_ACTIVE) { session_name('jvadmin'); @session_start(['read_and_close' => true]); }
    return $r = !empty($_SESSION['ok']);
}
function jv_admin_pill(string $q, string $label): void {
    if (!jv_is_admin()) return; ?>
<a class="adm-pill" href="<?= jv_base() ?>/admin/?<?= h($q) ?>">✏️ <?= h($label) ?></a>
<?php }

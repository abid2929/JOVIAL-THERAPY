<?php
require_once __DIR__ . '/inc/core.php';
require_once __DIR__ . '/inc/layout.php';
$id = preg_replace('/[^A-Z0-9-]/', '', (string)($_GET['id'] ?? ''));
define('JV_NOINDEX', 1);
jv_head('Thank you | Jovial Therapy by Essha', 'Your order is placed.');
jv_header();
?>
<main class="sec"><div class="wrap narrow"><div class="order-card done">
  <div class="done-ic">✓</div>
  <h2>Thank you! Your order is placed.</h2>
  <?php if ($id): ?><p>Order ID: <b><?= h($id) ?></b></p><?php endif; ?>
  <p class="muted">We will call you soon to confirm your order.</p>
  <a class="btn btn-wa" href="<?= h(jv_wa('Hi, I just placed order ' . $id)) ?>" target="_blank" rel="noopener"><?= jv_wa_icon() ?>Message us on WhatsApp</a>
  <a class="btn btn-ghost" href="<?= jv_base() ?>/">Back to home</a>
</div></div></main>
<?php jv_footer();

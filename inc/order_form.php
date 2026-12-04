<?php
// $main = product array (the landing page product) or null for home page
function jv_order_form(?array $main = null, bool $page = false): void {
    $s = jv_settings(); $all = jv_products(true); $B = jv_base();
    if ($main) usort($all, fn($a, $b) => ($b['slug'] === $main['slug']) <=> ($a['slug'] === $main['slug'])); // chosen product first ?>
<section class="order<?= $page ? ' order-page' : '' ?>" id="order">
  <div class="wrap">
    <div class="order-card">
      <div class="order-head">
        <span class="eyebrow">Cash on Delivery</span>
        <h2><?= jv_t('order_title') ?></h2>
        <p class="muted"><?= jv_t('order_text') ?></p>
      </div>
      <form id="orderForm" class="order-form" method="post" action="<?= $B ?>/order.php" novalidate>
        <input type="hidden" name="src" value="<?= h($main['slug'] ?? 'home') ?>">
<?php if ($page): ?>
        <div class="fields">
          <label class="f"><span>Your name *</span><input name="name" required autocomplete="name" placeholder="Full name"></label>
          <label class="f"><span>Mobile number *</span><input name="phone" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" maxlength="14"></label>
          <label class="f f-full"><span>Full address *</span><textarea name="address" required rows="2" placeholder="House, road, area, thana, district"></textarea></label>
          <div class="f f-full"><span>Delivery area *</span>
            <div class="zones">
              <label class="zone"><input type="radio" name="zone" value="dhaka" checked><span><b>Inside Dhaka</b><small><?= tk($s['ship_dhaka']) ?></small></span></label>
              <label class="zone"><input type="radio" name="zone" value="outside"><span><b>Outside Dhaka</b><small><?= tk($s['ship_outside']) ?></small></span></label>
            </div>
          </div>
          <label class="f f-full"><span>Note (optional)</span><input name="note" placeholder="Anything we should know?"></label>
        </div>
        <div class="pick">
          <div class="pick-title"><?= $main ? 'Your product' : 'Choose products' ?></div>
          <?php foreach ($all as $p): if ($main && $p['slug'] !== $main['slug']) continue; $on = $main ? $p['slug'] === $main['slug'] : $p['slug'] === 'therapy-hair-oil'; ?>
          <label class="pick-row<?= $on ? ' on' : '' ?>" data-slug="<?= h($p['slug']) ?>" data-price="<?= (int)$p['price'] ?>" data-free="<?= empty($p['free_ship']) ? 0 : 1 ?>">
            <input type="checkbox" class="pick-cb" <?= $on ? 'checked' : '' ?>>
            <span class="pick-img"><?php if ($p['image']): ?><img src="<?= h(jv_img($p['image'])) ?>" alt="" loading="lazy"<?= jv_img_style($p) ?>><?php else: ?><img src="<?= $B ?>/assets/img/mark.png" alt="" class="pm"><?php endif; ?></span>
            <span class="pick-txt"><b><?= h($p['name']) ?></b><small><?= h($p['size']) ?></small></span>
            <span class="pick-price"><?= tk($p['price']) ?></span>
            <span class="qty" onclick="event.preventDefault()">
              <button type="button" class="q-minus" aria-label="Less">−</button>
              <input type="number" name="qty[<?= h($p['slug']) ?>]" value="<?= $on ? 1 : 0 ?>" min="0" max="20" inputmode="numeric" aria-label="Quantity">
              <button type="button" class="q-plus" aria-label="More">+</button>
            </span>
          </label>
          <?php endforeach; ?>
        </div>
<?php else: ?>
        <div class="pick">
          <div class="pick-title">Choose products</div>
          <?php foreach ($all as $p): $on = $main ? $p['slug'] === $main['slug'] : $p['slug'] === 'therapy-hair-oil'; ?>
          <label class="pick-row<?= $on ? ' on' : '' ?>" data-slug="<?= h($p['slug']) ?>" data-price="<?= (int)$p['price'] ?>" data-free="<?= empty($p['free_ship']) ? 0 : 1 ?>">
            <input type="checkbox" class="pick-cb" <?= $on ? 'checked' : '' ?>>
            <span class="pick-img"><?php if ($p['image']): ?><img src="<?= h(jv_img($p['image'])) ?>" alt="" loading="lazy"<?= jv_img_style($p) ?>><?php else: ?><img src="<?= $B ?>/assets/img/mark.png" alt="" class="pm"><?php endif; ?></span>
            <span class="pick-txt"><b><?= h($p['name']) ?></b><small><?= h($p['size']) ?></small></span>
            <span class="pick-price"><?= tk($p['price']) ?></span>
            <span class="qty" onclick="event.preventDefault()">
              <button type="button" class="q-minus" aria-label="Less">−</button>
              <input type="number" name="qty[<?= h($p['slug']) ?>]" value="<?= $on ? 1 : 0 ?>" min="0" max="20" inputmode="numeric" aria-label="Quantity">
              <button type="button" class="q-plus" aria-label="More">+</button>
            </span>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="fields">
          <label class="f"><span>Your name *</span><input name="name" required autocomplete="name" placeholder="Full name"></label>
          <label class="f"><span>Mobile number *</span><input name="phone" required inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" maxlength="14"></label>
          <label class="f f-full"><span>Full address *</span><textarea name="address" required rows="2" placeholder="House, road, area, thana, district"></textarea></label>
          <div class="f f-full"><span>Delivery area *</span>
            <div class="zones">
              <label class="zone"><input type="radio" name="zone" value="dhaka" checked><span><b>Inside Dhaka</b><small><?= tk($s['ship_dhaka']) ?></small></span></label>
              <label class="zone"><input type="radio" name="zone" value="outside"><span><b>Outside Dhaka</b><small><?= tk($s['ship_outside']) ?></small></span></label>
            </div>
          </div>
          <label class="f f-full"><span>Note (optional)</span><input name="note" placeholder="Anything we should know?"></label>
        </div>
<?php endif; ?>
        <div class="sum">
          <div><span>Subtotal</span><b id="sSub">৳0</b></div>
          <div><span>Delivery charge</span><b id="sShip">৳0</b></div>
          <div class="sum-total"><span>Total (pay on delivery)</span><b id="sTotal">৳0</b></div>
        </div>
        <p class="form-err" id="formErr" role="alert"></p>
        <button class="btn btn-wa btn-block btn-lg" type="submit" id="orderBtn" data-label="<?= h(jv_traw('order_btn')) ?>"><?= jv_wa_icon() ?><span id="btnLbl"><?= jv_t('order_btn') ?></span> · <span id="btnTotal">৳0</span></button>
        <a id="waOrder" hidden href="<?= h(jv_wa()) ?>"></a>
        <p class="tiny muted center">🔒 Your details are only used to deliver your order.</p>
      </form>
      <div class="done" id="orderDone" hidden>
        <h2><?= L('Almost done! <span class="bn">প্রায় শেষ!</span>', 'প্রায় শেষ!') ?></h2>
        <ol class="done-steps">
          <li class="ok"><span>✓</span><div><b>Order details saved</b><small>Order ID <b id="doneId"></b> · Total <b id="doneTotal"></b></small></div></li>
          <li class="now"><span>2</span><div><b>Press "Send" in WhatsApp</b><small><?= jv_t('order_done') ?></small></div></li>
        </ol>
        <a class="btn btn-wa btn-lg btn-block" id="doneWa" href="#" target="_blank" rel="noopener"><?= jv_wa_icon() ?>Open WhatsApp &amp; send</a>
        <a class="btn btn-ghost" href="<?= $B ?>/">Back to home</a>
      </div>
    </div>
  </div>
</section>
<?php }

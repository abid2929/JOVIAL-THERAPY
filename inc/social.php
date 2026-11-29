<?php
// Videos + customer reviews (data, helpers and the public sections).

function jv_default_videos(): array {
    return [
        ['id' => 'brand-ad', 'kind' => 'brand', 'title' => 'Jovial Therapy Hair Oil', 'label' => 'Official video', 'file' => 'assets/video/brand-ad.mp4', 'poster' => 'assets/video/brand-ad.jpg', 'products' => '', 'active' => 1],
        ['id' => 'review-1', 'kind' => 'review', 'title' => 'Customer video review', 'label' => 'Customer review · রিভিউ', 'file' => 'assets/video/review-1.mp4', 'poster' => 'assets/video/review-1.jpg', 'products' => 'therapy-hair-oil,hair-care-combo', 'active' => 1],
        ['id' => 'review-2', 'kind' => 'review', 'title' => 'Customer video review', 'label' => 'Customer review · রিভিউ', 'file' => 'assets/video/review-2.mp4', 'poster' => 'assets/video/review-2.jpg', 'products' => 'therapy-hair-oil,hair-care-combo', 'active' => 1],
    ];
}
function jv_videos(bool $onlyActive = false, ?string $slug = null): array {
    $v = jv_load('videos', null);
    if (!is_array($v)) $v = jv_default_videos();
    if ($onlyActive) $v = array_values(array_filter($v, fn($x) => !empty($x['active'])));
    if ($slug !== null) $v = array_values(array_filter($v, fn($x) => in_array($slug, explode(',', $x['products']), true)));
    return $v;
}

function jv_reviews(?string $status = 'approved', ?string $slug = null): array {
    $r = jv_load('reviews', []);
    if ($status) $r = array_values(array_filter($r, fn($x) => $x['status'] === $status));
    if ($slug) $r = array_values(array_filter($r, fn($x) => $x['product'] === $slug));
    usort($r, fn($a, $b) => strcmp($b['created'], $a['created']));
    return $r;
}

// Resize an uploaded photo to JPEG (max side $max). Returns relative path or null.
function jv_image_save(string $tmp, string $prefix, int $max = 1400): ?string {
    if (!is_file($tmp) || filesize($tmp) > 10 * 1024 * 1024) return null;
    $info = @getimagesize($tmp); if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) return null;
    if (!is_dir(JV_ROOT . '/uploads')) @mkdir(JV_ROOT . '/uploads', 0755, true);
    $name = 'uploads/' . $prefix . '-' . date('ymdHis') . '-' . bin2hex(random_bytes(2)) . '.jpg';
    if (!function_exists('imagecreatefromstring')) return null; // need GD to strip anything unsafe
    $src = @imagecreatefromstring((string)file_get_contents($tmp)); if (!$src) return null;
    $w = imagesx($src); $hh = imagesy($src); $sc = min(1, $max / max($w, $hh));
    $nw = (int)round($w * $sc); $nh = (int)round($hh * $sc);
    $dst = imagecreatetruecolor($nw, $nh); imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
    imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $hh);
    return imagejpeg($dst, JV_ROOT . '/' . $name, 84) ? $name : null;
}

function jv_stars_n(int $n): string { $n = max(0, min(5, $n)); return '<span class="rv-stars" aria-label="' . $n . ' out of 5">' . str_repeat('★', $n) . '<i>' . str_repeat('★', 5 - $n) . '</i></span>'; }

/* ---------- public sections ---------- */
function jv_video_section(?string $slug = null): void {
    $vs = jv_videos(true, $slug); if (!$vs) return; $B = jv_base(); ?>
<section class="sec vids" id="videos">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Watch</span><h2>See it, hear it from real people</h2><p class="muted">Tap a video to play. Use the speaker button for sound.</p></div>
    <div class="vid-row">
      <?php foreach ($vs as $v): $src = preg_match('~^https?://~', $v['file']) ? $v['file'] : $B . '/' . $v['file']; ?>
      <figure class="vid<?= $v['kind'] === 'brand' ? ' vid-brand' : '' ?>">
        <video src="<?= h($src) ?>"<?= $v['poster'] ? ' poster="' . h(jv_img($v['poster'])) . '"' : '' ?> preload="none" playsinline disablepictureinpicture controlslist="nodownload noplaybackrate"></video>
        <div class="vid-bar">
          <button type="button" class="vb-play" aria-label="Play / pause"><svg class="i-play" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg><svg class="i-pause" viewBox="0 0 24 24"><path d="M6 5h4v14H6zm8 0h4v14h-4z"/></svg></button>
          <span class="vb-prog"><i></i></span>
          <button type="button" class="vb-mute" aria-label="Sound on / off"><svg class="i-on" viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4zM14 3.2v2.1a7 7 0 0 1 0 13.4v2.1a9 9 0 0 0 0-17.6z"/></svg><svg class="i-off" viewBox="0 0 24 24"><path d="M3 9v6h4l5 5V4L7 9H3zm13.6 3 2.7-2.7-1.4-1.4-2.7 2.7-2.7-2.7-1.4 1.4 2.7 2.7-2.7 2.7 1.4 1.4 2.7-2.7 2.7 2.7 1.4-1.4z"/></svg></button>
        </div>
        <figcaption><em><?= h($v['label']) ?></em><b><?= h($v['title']) ?></b></figcaption>
      </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php }

function jv_reviews_section(?string $slug = null): void {
    $s = jv_settings(); $B = jv_base();
    $all = jv_reviews('approved', $slug); $avg = $all ? round(array_sum(array_column($all, 'rating')) / count($all), 1) : 0;
    $ps = jv_products(true); ?>
<section class="sec reviews" id="reviews">
  <div class="wrap">
    <div class="sec-head"><span class="eyebrow">Reviews</span><h2>What customers say</h2></div>
    <div class="rv-sum">
      <div class="rv-score"><?php if ($all): ?><b><?= number_format($avg, 1) ?></b><?= jv_stars_n((int)round($avg)) ?><small><?= count($all) ?> review<?= count($all) > 1 ? 's' : '' ?> on this website</small><?php else: ?><b>96%</b><span class="rv-stars">★★★★★</span><small>recommend us on Facebook</small><?php endif; ?></div>
      <div class="rv-cta"><p><?= L('Used Jovial? Your review helps others choose. <span class="bn">আপনার মতামত লিখুন।</span>', 'Jovial ব্যবহার করেছেন? আপনার রিভিউ অন্যদের বেছে নিতে সাহায্য করবে।') ?></p>
        <div class="rv-btns"><button type="button" class="btn btn-pink" data-open-review>★ Write a review</button><a class="btn btn-ghost" href="<?= h($s['facebook']) ?>" target="_blank" rel="noopener">Facebook reviews</a></div></div>
    </div>
    <?php if ($all): ?>
    <div class="rv-grid">
      <?php foreach ($all as $i => $r): $pp = jv_product($r['product']); ?>
      <article class="rv<?= $i >= 6 ? ' rv-more' : '' ?>">
        <div class="rv-top"><span class="rv-av"><?= h(mb_strtoupper(mb_substr($r['name'], 0, 1))) ?></span><span><b><?= h($r['name']) ?></b><small><?= h($r['area'] ?: 'Bangladesh') ?> · <?= date('d M Y', strtotime($r['created'])) ?></small></span><?= jv_stars_n((int)$r['rating']) ?></div>
        <p><?= nl2br(h($r['text'])) ?></p>
        <?php if (!empty($r['photo'])): ?><img src="<?= h(jv_img($r['photo'])) ?>" alt="Photo from <?= h($r['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="rv-foot"><?php if ($pp): ?><span>✔ <?= h($pp['name']) ?></span><?php endif; ?><?php if (($r['source'] ?? '') === 'facebook'): ?><span class="rv-fb">from Facebook</span><?php endif; ?></div>
      </article>
      <?php endforeach; ?>
    </div>
    <?php if (count($all) > 6): ?><div class="center"><button type="button" class="btn btn-ghost" onclick="this.closest('.reviews').classList.add('all');this.remove()">Show all <?= count($all) ?> reviews</button></div><?php endif; ?>
    <?php else: ?><p class="center muted rv-empty">Be the first to review on our website. ✨</p><?php endif; ?>
  </div>
  <dialog class="rv-dlg" id="rvDlg">
    <form class="rv-form" method="post" action="<?= $B ?>/review.php" enctype="multipart/form-data" id="rvForm">
      <button type="button" class="rv-x" aria-label="Close" data-close-review>×</button>
      <h3><?= L('Write a review <span class="bn">রিভিউ লিখুন</span>', 'রিভিউ লিখুন') ?></h3>
      <div class="rv-rate" role="radiogroup" aria-label="Your rating"><?php for ($n = 5; $n >= 1; $n--): ?><input type="radio" name="rating" id="rr<?= $n ?>" value="<?= $n ?>" <?= $n === 5 ? 'checked' : '' ?>><label for="rr<?= $n ?>" title="<?= $n ?> stars">★</label><?php endfor; ?></div>
      <label class="f"><span>Product</span><select name="product"><?php foreach ($ps as $x): ?><option value="<?= h($x['slug']) ?>" <?= $x['slug'] === $slug ? 'selected' : '' ?>><?= h($x['name']) ?></option><?php endforeach; ?></select></label>
      <div class="rv-2"><label class="f"><span>Your name *</span><input name="name" required maxlength="40" placeholder="Name"></label>
        <label class="f"><span>Area</span><input name="area" maxlength="40" placeholder="e.g. Mirpur, Dhaka"></label></div>
      <label class="f"><span>Your review *</span><textarea name="text" required minlength="10" maxlength="800" rows="4" placeholder="How did it work for you? / কেমন লাগলো?"></textarea></label>
      <label class="f"><span>Photo (optional)</span><input type="file" name="photo" accept="image/*"></label>
      <input type="text" name="jv_trap_x9" class="hp" tabindex="-1" autocomplete="new-password" aria-hidden="true">
      <p class="rv-err" id="rvErr"></p>
      <button class="btn btn-pink btn-lg rv-send">Send review</button>
      <p class="tiny muted">Reviews show on the website after a quick check. / যাচাই করে সাইটে দেখানো হবে।</p>
    </form>
    <div class="rv-thanks" id="rvThanks" hidden><b>Thank you! 💖</b><p>Your review was sent. It will show here after a quick check.</p><button type="button" class="btn btn-ghost" data-close-review>Close</button></div>
  </dialog>
</section>
<?php }

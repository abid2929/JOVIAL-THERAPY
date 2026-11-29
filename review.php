<?php
// Public review form: saves as "pending"; admin approves it in Admin > Reviews.
require __DIR__ . '/inc/core.php';
require __DIR__ . '/inc/social.php';
$ajax = (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json');
function rv_out(array $r, bool $ajax): void {
    if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode($r, JSON_UNESCAPED_UNICODE); exit; }
    $back = jv_base() . '/' . (!empty($_POST['product']) ? 'product/' . rawurlencode($_POST['product']) . '/' : '') . '#reviews';
    if ($r['ok']) { header('Location: ' . $back); exit; }
    http_response_code(400); echo '<p style="font:16px sans-serif;padding:30px">' . htmlspecialchars($r['error']) . ' <a href="javascript:history.back()">Go back</a></p>'; exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ' . jv_base() . '/'); exit; }
if (!empty($_POST['jv_trap_x9'])) rv_out(['ok' => true], $ajax);
$name = trim(mb_substr(strip_tags((string)($_POST['name'] ?? '')), 0, 40));
$area = trim(mb_substr(strip_tags((string)($_POST['area'] ?? '')), 0, 40));
$text = trim(mb_substr(strip_tags((string)($_POST['text'] ?? '')), 0, 800));
$rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
$slug = (string)($_POST['product'] ?? '');
if (!jv_product($slug)) rv_out(['ok' => false, 'error' => 'Please choose a product.'], $ajax);
if ($name === '') rv_out(['ok' => false, 'error' => 'Please write your name.'], $ajax);
if (mb_strlen($text) < 10) rv_out(['ok' => false, 'error' => 'Please write a little more (at least 10 letters).'], $ajax);
if (preg_match('~https?://|www\.~i', $text)) rv_out(['ok' => false, 'error' => 'Links are not allowed in reviews.'], $ajax);

$lock = fopen(JV_DATA . '/.lock', 'c'); flock($lock, LOCK_EX);
$key = sha1(($_SERVER['REMOTE_ADDR'] ?? '') . 'jv'); $rl = jv_load('review_rl', []);
$rl = array_filter($rl, fn($t) => $t > time() - 3600);
$mine = array_filter($rl, fn($t, $k) => strpos($k, $key) === 0, ARRAY_FILTER_USE_BOTH);
if (count($mine) >= 3) { flock($lock, LOCK_UN); rv_out(['ok' => false, 'error' => 'Too many reviews from this phone. Please try later.'], $ajax); }
$photo = '';
if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) $photo = (string)jv_image_save($_FILES['photo']['tmp_name'], 'review', 1000);
$all = jv_load('reviews', []);
$all[] = ['id' => 'R' . date('ymdHis') . bin2hex(random_bytes(2)), 'product' => $slug, 'name' => $name, 'area' => $area, 'rating' => $rating, 'text' => $text, 'photo' => $photo, 'status' => 'pending', 'source' => 'site', 'created' => date('Y-m-d H:i:s')];
jv_save('reviews', $all);
$rl[$key . '-' . microtime(true)] = time(); jv_save('review_rl', $rl);
flock($lock, LOCK_UN);
rv_out(['ok' => true], $ajax);

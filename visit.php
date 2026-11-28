<?php
// Called once per browser tab by site.js. Saves one visit row (no IP). Returns 204.
require __DIR__ . '/inc/core.php';
require __DIR__ . '/inc/track.php';
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(204); exit; }
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if (jv_is_bot($ua)) { http_response_code(204); exit; }
parse_str(ltrim((string)($_POST['qs'] ?? ''), '?'), $q);
$ref = mb_substr((string)($_POST['ref'] ?? ''), 0, 300);
$page = preg_replace('~[^a-z0-9/_-]~', '', strtolower((string)($_POST['page'] ?? '')));
[$src, $detail] = jv_visit_source($q, $ref, (string)($_SERVER['HTTP_HOST'] ?? ''));
$secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
$new = empty($_COOKIE['jv_vid']) || !preg_match('/^[a-f0-9]{16}$/', $_COOKIE['jv_vid']);
$vid = $new ? bin2hex(random_bytes(8)) : $_COOKIE['jv_vid'];
setcookie('jv_vid', $vid, ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax', 'secure' => $secure, 'httponly' => true]);
if ($src !== 'Direct') setcookie('jv_src', json_encode([$src, $detail]), ['expires' => time() + 30 * 86400, 'path' => '/', 'samesite' => 'Lax', 'secure' => $secure, 'httponly' => true]);
jv_visit_log(['t' => date('Y-m-d H:i:s'), 'v' => $vid, 'n' => $new ? 1 : 0, 's' => $src, 'd' => $detail, 'p' => $page ?: '/', 'dev' => jv_device($ua)]);
http_response_code(204);

<?php
// Visitor tracking (no IP stored) + Facebook Conversions API + helpers for the admin Visitors page.
// Visits are kept in data/visits/YYYY-MM-DD.log.php (one JSON per line), 120 days.

function jv_visits_dir(): string { return JV_DATA . '/visits'; }

function jv_is_bot(string $ua): bool {
    return $ua === '' || (bool)preg_match('~bot|crawl|spider|slurp|facebookexternalhit|headless|lighthouse|pingdom|preview|python|curl|wget|monitor~i', $ua);
}

function jv_device(string $ua): string {
    if (preg_match('~iPad|Tablet~i', $ua)) return 'Tablet';
    if (preg_match('~Mobi|Android|iPhone~i', $ua)) return 'Phone';
    return 'Computer';
}

// Where did the visitor come from? Returns [source, detail]
function jv_visit_source(array $q, string $ref, string $selfHost = ''): array {
    $us = strtolower((string)($q['utm_source'] ?? '')); $um = strtolower((string)($q['utm_medium'] ?? ''));
    $camp = mb_substr((string)($q['utm_campaign'] ?? ''), 0, 80); $cont = mb_substr((string)($q['utm_content'] ?? ''), 0, 80);
    $detail = trim($camp . ($cont !== '' ? ' · ' . $cont : ''));
    $paid = (bool)preg_match('~cpc|paid|ads?$|ppc|paid_social~', $um);
    if (in_array($us, ['facebook', 'fb', 'meta', 'ig', 'instagram'], true)) return [$paid ? 'Facebook Ads' : ($us === 'ig' || $us === 'instagram' ? 'Instagram' : 'Facebook'), $detail];
    if (!empty($q['gclid']) || !empty($q['gbraid']) || !empty($q['wbraid']) || ($us === 'google' && $paid)) return ['Google Ads', $detail];
    if ($us !== '') return [ucfirst($us), $detail];
    if (!empty($q['fbclid'])) return ['Facebook', ''];
    $h = strtolower((string)parse_url($ref, PHP_URL_HOST));
    if ($h === '' || ($selfHost !== '' && $h === strtolower($selfHost))) return ['Direct', ''];
    if (strpos($ref, 'android-app://com.google.android.googlequicksearchbox') === 0) return ['Google Discover', ''];
    $map = ['facebook.' => 'Facebook', 'fb.' => 'Facebook', 'messenger.' => 'Messenger', 'instagram.' => 'Instagram', 'google.' => 'Google Search', 'bing.' => 'Bing',
            'youtube.' => 'YouTube', 'tiktok.' => 'TikTok', 'whatsapp.' => 'WhatsApp', 'wa.me' => 'WhatsApp', 'chatgpt.' => 'ChatGPT', 'openai.' => 'ChatGPT', 't.co' => 'X (Twitter)', 'x.com' => 'X (Twitter)'];
    foreach ($map as $k => $v) if (strpos($h, $k) !== false) return [$v, ''];
    return ['Other site', preg_replace('~^www\.~', '', $h)];
}

function jv_visit_log(array $row): void {
    $d = jv_visits_dir(); if (!is_dir($d)) @mkdir($d, 0755, true);
    $f = $d . '/' . date('Y-m-d') . '.log.php';
    if (!is_file($f)) {
        @file_put_contents($f, "<?php http_response_code(404); exit; ?>\n", LOCK_EX);
        foreach (glob($d . '/*.log.php') ?: [] as $old) if (filemtime($old) < time() - 120 * 86400) @unlink($old); // keep 120 days
    }
    @file_put_contents($f, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX);
}

function jv_visits(int $days): array {
    $out = []; $d = jv_visits_dir();
    for ($i = $days - 1; $i >= 0; $i--) {
        $f = $d . '/' . date('Y-m-d', strtotime("-$i day")) . '.log.php';
        if (!is_file($f)) continue;
        foreach (file($f, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $k => $line) { if ($k === 0) continue; $r = json_decode($line, true); if (is_array($r)) $out[] = $r; }
    }
    return $out;
}

/* ---------- Facebook Conversions API (server side, works even with ad blockers / iOS) ---------- */
function jv_capi(string $event, array $user, array $custom, string $eventId, string $url): void {
    $s = jv_settings();
    $px = preg_replace('/\D/', '', (string)($s['fb_pixel'] ?? '')); $tok = trim((string)($s['fb_capi_token'] ?? ''));
    if ($px === '' || $tok === '' || !function_exists('curl_init')) return;
    $ud = ['client_ip_address' => $_SERVER['REMOTE_ADDR'] ?? '', 'client_user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '', 'country' => [hash('sha256', 'bd')]];
    if (!empty($_COOKIE['_fbp'])) $ud['fbp'] = $_COOKIE['_fbp'];
    if (!empty($_COOKIE['_fbc'])) $ud['fbc'] = $_COOKIE['_fbc'];
    if (!empty($user['phone'])) $ud['ph'] = [hash('sha256', '88' . preg_replace('/\D/', '', $user['phone']))];
    if (!empty($user['name'])) { $parts = preg_split('/\s+/', mb_strtolower(trim($user['name']))); $ud['fn'] = [hash('sha256', $parts[0])]; if (count($parts) > 1) $ud['ln'] = [hash('sha256', end($parts))]; }
    if (!empty($user['city'])) $ud['ct'] = [hash('sha256', preg_replace('/[^a-z]/', '', mb_strtolower($user['city'])))];
    $body = ['data' => [['event_name' => $event, 'event_time' => time(), 'event_id' => $eventId, 'action_source' => 'website', 'event_source_url' => $url, 'user_data' => $ud, 'custom_data' => $custom]]];
    if (!empty($s['fb_test_code'])) $body['test_event_code'] = trim($s['fb_test_code']);
    $ch = curl_init('https://graph.facebook.com/v19.0/' . $px . '/events?access_token=' . rawurlencode($tok));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4]);
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
    $log = jv_load('capi_log', []); array_unshift($log, ['t' => date('Y-m-d H:i:s'), 'event' => $event, 'id' => $eventId, 'ok' => $code === 200, 'msg' => mb_substr((string)$res, 0, 200)]);
    jv_save('capi_log', array_slice($log, 0, 30));
}

// ---- Telegram: new order message on the owner's phone ----
function jv_tg_call(string $token, string $method, array $data = []): ?array {
    if ($token === '' || !function_exists('curl_init')) return null;
    $ch = curl_init('https://api.telegram.org/bot' . $token . '/' . $method);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 6, CURLOPT_CONNECTTIMEOUT => 4, CURLOPT_POST => true, CURLOPT_POSTFIELDS => $data]);
    $r = curl_exec($ch); curl_close($ch);
    $j = is_string($r) ? json_decode($r, true) : null;
    return is_array($j) ? $j : null;
}
function jv_telegram(string $text): bool {
    $s = jv_settings(); $tok = trim((string)($s['tg_token'] ?? '')); $chat = trim((string)($s['tg_chat'] ?? ''));
    if ($tok === '' || $chat === '') return false;
    $r = jv_tg_call($tok, 'sendMessage', ['chat_id' => $chat, 'text' => $text, 'disable_web_page_preview' => 'true']);
    return !empty($r['ok']);
}

<?php
// Jovial Therapy by Essha - core helpers (PHP 7.4+, no database needed)
declare(strict_types=1);
define('JV_VER', '1.9.3');
define('JV_ROOT', dirname(__DIR__));
define('JV_DATA', JV_ROOT . '/data');
date_default_timezone_set('Asia/Dhaka');

function jv_base(): string {
    // URL path of the site root, e.g. "" or "/shop"
    $sn = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($sn), '/');
    if (substr($dir, -6) === '/admin') $dir = substr($dir, 0, -6);
    return $dir === '/' ? '' : $dir;
}
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function tk($n): string { return '৳' . number_format((float)$n); }

/* ---------- tiny JSON store (files are .php so nobody can read them in a browser) ---------- */
function jv_file(string $name): string { return JV_DATA . '/' . $name . '.json.php'; }
function jv_load(string $name, $default) {
    $f = jv_file($name);
    if (!is_file($f)) return $default;
    $raw = (string)file_get_contents($f);
    $raw = preg_replace('/^<\?php[^\n]*\n/', '', $raw);
    $d = json_decode($raw, true);
    return is_array($d) ? $d : $default;
}
function jv_save(string $name, $data): bool {
    if (!is_dir(JV_DATA)) @mkdir(JV_DATA, 0755, true);
    $json = "<?php http_response_code(404); exit; ?>\n" . json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $tmp = jv_file($name) . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) === false) return false;
    return rename($tmp, jv_file($name));
}

/* ---------- settings ---------- */
function jv_default_settings(): array {
    return [
        'brand' => 'Jovial Therapy by Essha',
        'phone' => '01538-885010',
        'whatsapp' => '01538885010',
        'facebook' => 'https://www.facebook.com/Jovialtherapybyessha',
        'instagram' => 'https://www.instagram.com/jovialtherapybyessha',
        'messenger' => 'https://m.me/Jovialtherapybyessha',
        'ship_dhaka' => 60,
        'ship_outside' => 130,
        'fb_pixel' => '', 'fb_capi_token' => '', 'fb_test_code' => '', 'ga4_id' => '', 'gsc_verify' => '', 'site_url' => '', 'fb_domain_verify' => '',
        'order_email' => '',
        'followers' => '134K',
        'rating_text' => '96% recommend (49 reviews)',
        'notice' => 'Cash on Delivery all over Bangladesh',
        'hero_image' => '', 'lp_more' => 0, 'hero_pos' => '',
        'password_hash' => '',
    ];
}
function jv_settings(): array { return array_merge(jv_default_settings(), jv_load('settings', [])); }

/* ---------- products ---------- */
function jv_default_products(): array {
    return [
        [
            'slug' => 'therapy-hair-oil', 'name' => 'Therapy Hair Oil', 'size' => '120 ml',
            'price' => 600, 'old_price' => 0, 'badge' => 'Signature', 'active' => 1,
            'image' => 'assets/img/hair-oil.jpg',
            'tagline' => '10 organic oils and 110 herbs in one bottle, for hair fall care',
            'desc' => 'Our signature oil, made in Bangladesh. Jovial Therapy Hair Oil is a slow herbal infusion of 10 types of organic oil, including coconut, black seed, mint, onion, pure sesame, flaxseed and mustard oil, with 110 other organic herbs. You can see the real herbs resting inside every bottle. A gentle scalp massage two or three times a week turns hair care into a calm, relaxing ritual and keeps your hair nourished from root to tip.',
            'benefits' => "Made to help with hair fall care\nNourishes the scalp and hair roots\nAdds natural shine and softness\nHelps keep a dry scalp comfortable\n100% natural, made in Bangladesh",
            'ingredients' => "Organic coconut oil\nBlack seed oil\nMint oil\nOnion oil\nPure sesame oil\nFlaxseed oil\nMustard oil\n110 other organic herbs",
            'howto' => "Part your hair and apply a little oil to the scalp.\nMassage gently with your fingertips for 5 to 10 minutes.\nLeave it on for 1 to 2 hours, or overnight.\nWash with a mild shampoo. Use 2 to 3 times a week.",
        ],
        [
            'slug' => 'herbal-hair-pack', 'name' => 'Herbal Hair Pack', 'size' => '',
            'price' => 200, 'old_price' => 0, 'badge' => '', 'active' => 1,
            'image' => 'assets/img/hair-pack.jpg',
            'tagline' => 'Fine herbal powder for a fresh, clean weekly hair care',
            'desc' => 'Jovial Herbal Hair Pack is a finely ground herbal powder that comes in an easy screw-top jar. Mix a few spoons with water into a smooth paste, spread it from the scalp to the tips, relax for 20 to 30 minutes and rinse. It is a simple weekly treat that leaves your hair feeling clean, light and fresh. Use it with Therapy Hair Oil for complete care from scalp to tips.',
            'benefits' => "Natural herbal care for your weekly routine\nLeaves hair feeling clean, light and fresh\nEasy to mix: just add water\nPairs perfectly with Therapy Hair Oil",
            'ingredients' => '',
            'howto' => "Mix the pack with water to make a smooth paste.\nApply from the scalp to the tips of your hair.\nLeave it on for 20 to 30 minutes.\nRinse well with water. Use once a week.",
        ],
        [
            'slug' => 'jovial-coconut-oil', 'name' => 'Jovial Coconut Oil', 'size' => '250 ml',
            'price' => 540, 'old_price' => 0, 'badge' => '', 'active' => 1,
            'image' => 'assets/img/coconut-oil.jpg',
            'tagline' => 'Clear, golden coconut oil for soft, healthy-looking hair',
            'desc' => 'Jovial Coconut Oil is clear, golden coconut oil in a tall 250 ml bottle with an easy flip cap. It is light enough for everyday use: a little on the scalp and lengths keeps dry hair soft and conditioned, and it works just as well for skin. A simple, honest oil that every home needs.',
            'benefits' => "Softens and conditions dry hair\nLight and easy for daily use\nGood for hair and body\nEasy flip-cap bottle, no mess",
            'ingredients' => 'Coconut oil',
            'howto' => "Take a small amount on your palms.\nMassage into the scalp and hair.\nLeave on for an hour or overnight, then wash.\nIn winter coconut oil can turn solid. Warm the bottle in your hands or in warm water.",
        ],
        [
            'slug' => 'hair-care-combo', 'name' => 'Hair Care Combo', 'size' => 'Oil 120 ml + Pack',
            'price' => 800, 'old_price' => 0, 'badge' => 'Free delivery', 'active' => 1, 'free_ship' => 1,
            'image' => 'assets/img/combo.jpg',
            'tagline' => 'Therapy Hair Oil + Herbal Hair Pack, with FREE delivery',
            'desc' => 'Get the full Jovial routine in one order. Massage with Therapy Hair Oil two or three times a week to nourish the scalp, and treat your hair to the Herbal Hair Pack once a week for a clean, fresh finish. Two products that work together, one easy delivery.',
            'benefits' => "Both products in one order\nA simple weekly routine: oil + pack\nFREE delivery all over Bangladesh",
            'ingredients' => "1 × Therapy Hair Oil (120 ml), 600 tk\n1 × Herbal Hair Pack, 200 tk",
            'howto' => "Oil 2 to 3 times a week: massage into the scalp, leave 1 to 2 hours or overnight, then wash.\nHair Pack once a week: mix with water, apply for 20 to 30 minutes, then rinse.",
        ],
        [
            'slug' => 'full-care-combo', 'name' => 'Full Care Combo', 'size' => 'Hair Oil + Hair Pack + Coconut Oil',
            'price' => 1340, 'old_price' => 0, 'badge' => 'Free delivery', 'active' => 1, 'free_ship' => 1,
            'image' => 'assets/img/combo-3.jpg',
            'tagline' => 'All 3 Jovial products in one box, with FREE delivery',
            'desc' => "Get all three Jovial products together: Therapy Hair Oil (120 ml), Herbal Hair Pack and Jovial Coconut Oil (250 ml). Price: 600 + 200 + 540 = 1340 tk for all three, and delivery is FREE anywhere in Bangladesh.",
            'benefits' => "3 products in one order: Hair Oil, Hair Pack, Coconut Oil\nFREE delivery all over Bangladesh\nAll 3 for 1340 tk, no delivery charge\nComplete care: scalp oil, weekly pack and daily coconut oil",
            'ingredients' => "1 × Therapy Hair Oil (120 ml), 600 tk\n1 × Herbal Hair Pack, 200 tk\n1 × Jovial Coconut Oil (250 ml), 540 tk",
            'howto' => "Therapy Hair Oil, 2 to 3 times a week: massage into the scalp, leave 1 to 2 hours or overnight, then wash.\nHerbal Hair Pack, once a week: mix with water, apply for 20 to 30 minutes, then rinse.\nCoconut Oil, any day: a little on dry hair and lengths for softness.",
        ],
    ];
}
function jv_products(bool $onlyActive = false): array {
    $p = jv_load('products', null);
    if (!is_array($p) || !$p) { $p = jv_default_products(); jv_save('products', $p); }
    // v1.8: refresh untouched sample texts with the new descriptions
    $oldD = ['72c91acb2dd6f6c47d21f6532d511c5c','f60466f419e60f7184df64043adbc0d2','d1ec88429b18575d0901d382cbf666d2','d6caf90d382c6d9516be6b4ca36c7b8e']; $ch = false;
    foreach (jv_default_products() as $d) foreach ($p as $k => $x) if ($x['slug'] === $d['slug'] && in_array(md5((string)$x['desc']), $oldD, true)) {
        foreach (['tagline', 'desc', 'benefits'] as $f) $p[$k][$f] = $d[$f]; $ch = true;
    }
    // v1.9.1: 2-product combo gets free delivery (only if the owner never edited its text); 3-product combo added once
    $oldCombo = 'Get the full Jovial routine in one order. Massage with Therapy Hair Oil two or three times a week to nourish the scalp, and treat your hair to the Herbal Hair Pack once a week for a clean, fresh finish. Two products that work together, one easy delivery.';
    $defs = []; foreach (jv_default_products() as $d) $defs[$d['slug']] = $d;
    foreach ($p as $k => $x) if ($x['slug'] === 'hair-care-combo' && empty($x['free_ship']) && trim((string)$x['desc']) === $oldCombo && !jv_load('mig_191', 0)) {
        foreach (['badge', 'free_ship', 'tagline', 'benefits', 'ingredients'] as $f) $p[$k][$f] = $defs['hair-care-combo'][$f];
        foreach (['badge', 'tagline', 'benefits', 'ingredients'] as $f) unset($p[$k][$f . '_bn']);
        $ch = true;
    }
    if (!jv_load('mig_191', 0)) {
        if (!in_array('full-care-combo', array_column($p, 'slug'), true)) { $p[] = $defs['full-care-combo']; $ch = true; }
        jv_save('mig_191', 1);
    }
    if ($ch) jv_save('products', $p);
    if ($onlyActive) $p = array_values(array_filter($p, fn($x) => !empty($x['active'])));
    return jv_products_lang($p);
}
function jv_product(string $slug): ?array {
    foreach (jv_products() as $p) if ($p['slug'] === $slug) return $p;
    return null;
}
function jv_lines($s): array { return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string)$s)))); }
function jv_img(string $path): string {
    if (preg_match('~^https?://~', $path)) return $path;
    $rel = ltrim($path, '/');
    $f = JV_ROOT . '/' . $rel;
    if (strpos($rel, '?') === false && is_file($f)) $rel .= '?v=' . substr(md5_file($f), 0, 8);
    return jv_base() . '/' . $rel;
}
function jv_order_url(string $slug = ''): string { return jv_base() . '/order/' . ($slug !== '' ? '?p=' . rawurlencode($slug) : ''); }
function jv_cart_icon(): string { return '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4zM1 2v2h2l3.6 7.59-1.35 2.45A2 2 0 0 0 7 17h12v-2H7.42a.25.25 0 0 1-.22-.37l.9-1.63h7.45a2 2 0 0 0 1.75-1.03l3.58-6.49A1 1 0 0 0 20 4H5.21l-.94-2zm16 16a2 2 0 1 0 0 4 2 2 0 0 0 0-4z"/></svg>'; }
function jv_url(string $slug): string { return jv_base() . '/product/' . rawurlencode($slug); }
function jv_wa(string $text = ''): string {
    $s = jv_settings();
    $n = preg_replace('/\D/', '', $s['whatsapp']);
    if (strlen($n) === 11 && $n[0] === '0') $n = '88' . $n;
    return 'https://wa.me/' . $n . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
function jv_tel(): string { return 'tel:' . preg_replace('/[^\d+]/', '', jv_settings()['phone']); }

/* ---------- orders ---------- */
function jv_orders(): array { return jv_load('orders', []); }
function jv_statuses(): array {
    return [
        'new' => ['New', 'নতুন'], 'confirmed' => ['Confirmed', 'কনফার্ম'], 'shipped' => ['Shipped', 'পাঠানো হয়েছে'],
        'delivered' => ['Delivered', 'ডেলিভারি হয়েছে'], 'cancelled' => ['Cancelled', 'বাতিল'],
    ];
}

/* Product visual: real photo if set, otherwise a branded art tile (never a fake product photo) */
// photo frame settings from admin: focus point, fit (cover/contain), zoom
function jv_img_style(array $p): string {
    $st = '';
    $pos = (string)($p['img_pos'] ?? ''); if (preg_match('/^(\d{1,3})% (\d{1,3})%$/', $pos, $m) && ($m[1] != 50 || $m[2] != 50)) $st .= 'object-position:' . min(100, (int)$m[1]) . '% ' . min(100, (int)$m[2]) . '%;';
    if (($p['img_fit'] ?? '') === 'contain') $st .= 'object-fit:contain;background:#fff;';
    $z = (float)($p['img_zoom'] ?? 1); if ($z > 1.01 && $z <= 2.5) { $st .= 'scale:' . round($z, 2) . ';transform-origin:' . ($pos ?: '50% 50%') . ';'; }
    return $st === '' ? '' : ' style="' . h($st) . '"';
}
function jv_visual(array $p, string $cls = ''): string {
    if (!empty($p['image'])) {
        $rib = '';
        return '<div class="vis ' . h($cls) . '"><img src="' . h(jv_img($p['image'])) . '" alt="' . h($p['name']) . '" loading="lazy" decoding="async"' . jv_img_style($p) . '>' . $rib . '</div>';
    }
    $art = [
        'herbal-hair-pack' => ['pack', '#f7dfe9', '#e9f4e4'],
        'jovial-coconut-oil' => ['coco', '#f6efe3', '#e3f1e0'],
        'hair-care-combo' => ['combo', '#fbe3ee', '#e2f2dc'],
        'full-care-combo' => ['combo', '#fbe3ee', '#e2f2dc'],
    ][$p['slug']] ?? ['leaf', '#f7e6ee', '#e6f3e2'];
    $svg = jv_art($art[0]);
    if ($art[0] === 'combo' && ($oil = jv_product('therapy-hair-oil')) && !empty($oil['image'])) {
        $svg = '<img class="combo-oil" src="' . h(jv_img($oil['image'])) . '" alt="" loading="lazy">' . '<span class="combo-plus">+</span>' . jv_art('pack');
    }
    return '<div class="vis art art-' . $art[0] . ' ' . h($cls) . '" style="--a:' . $art[1] . ';--b:' . $art[2] . '">'
        . '<img class="art-mark" src="' . h(jv_img('assets/img/mark.png')) . '" alt="">'
        . '<div class="art-pic">' . $svg . '</div>'
        . '<div class="art-name"><b>' . h($p['name']) . '</b>' . ($p['size'] ? '<span>' . h($p['size']) . '</span>' : '') . '</div></div>';
}
function jv_art(string $k): string {
    if ($k === 'coco') return '<svg viewBox="0 0 200 160" aria-hidden="true"><ellipse cx="100" cy="146" rx="80" ry="8" fill="#000" opacity=".07"/><path d="M40 70c20-40 70-50 92-22" stroke="#3a9a46" stroke-width="5" fill="none" stroke-linecap="round"/><path d="M60 56c-8-14-26-18-38-12M80 48c0-16 10-28 26-30M104 48c10-12 28-14 40-6" stroke="#3a9a46" stroke-width="4" fill="none" stroke-linecap="round"/><circle cx="72" cy="104" r="40" fill="#7a4b2a"/><circle cx="72" cy="104" r="33" fill="#fffaf0"/><circle cx="72" cy="104" r="22" fill="#f6efdd"/><rect x="112" y="62" width="56" height="80" rx="14" fill="#fff" opacity=".9" stroke="#d9cbb0" stroke-width="2"/><rect x="118" y="54" width="44" height="14" rx="5" fill="#3a9a46"/><rect x="118" y="92" width="44" height="40" rx="8" fill="#fdf6e6"/><circle cx="140" cy="112" r="9" fill="#e4007c" opacity=".85"/></svg>';
    if ($k === 'pack') return '<svg viewBox="0 0 200 160" aria-hidden="true"><ellipse cx="100" cy="146" rx="80" ry="8" fill="#000" opacity=".07"/><path d="M30 92h140c0 32-30 52-70 52S30 124 30 92z" fill="#9b6a3f"/><ellipse cx="100" cy="92" rx="70" ry="14" fill="#6f8f3c"/><ellipse cx="100" cy="90" rx="60" ry="9" fill="#86a64c"/><path d="M128 80l40-52" stroke="#c49a6c" stroke-width="7" stroke-linecap="round"/><path d="M38 70c-6-22 6-38 26-44-2 22-10 36-26 44zM150 120c18-4 30 4 34 18-16 2-28-4-34-18z" fill="#3a9a46"/><circle cx="58" cy="132" r="5" fill="#e4007c"/><circle cx="68" cy="138" r="4" fill="#f06aa8"/></svg>';
    return '<svg viewBox="0 0 200 160" aria-hidden="true"><path d="M100 140c-40-30-50-80-10-120 40 40 30 90 10 120z" fill="#3a9a46"/></svg>';
}
function jv_wa_icon(): string { return '<svg class="wa-ic" viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15l-1.4 5 5.1-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8s-.4-.1-.6.1-.6.8-.8 1-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.2-.4.2-.4.7-1.3.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5a1 1 0 0 0-.7.3 3 3 0 0 0-.9 2.2 5.2 5.2 0 0 0 1.1 2.7 11.8 11.8 0 0 0 4.5 4c1.7.7 2.3.8 3.2.6.5-.1 1.5-.6 1.7-1.2s.2-1.1.2-1.2-.2-.2-.5-.3z"/></svg>'; }
function jv_asset_v(string $rel): string { $f = JV_ROOT . '/' . $rel; return JV_VER . (is_file($f) ? '.' . substr(md5_file($f), 0, 8) : ''); }
require_once __DIR__ . '/texts.php';
require_once __DIR__ . '/lang.php';

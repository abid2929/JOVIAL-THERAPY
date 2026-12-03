<?php
// Every visible website text, editable in Admin → Website text. {phone} {dhaka} {outside} {followers} are filled in automatically.

function jv_text_groups(): array {
    // key => [label, bangla label, default, type(line|area|list|faq)]
    return [
        'Home: top part / হোম পেজের উপরের অংশ' => [
            'hero_eyebrow' => ['Small line above title', 'শিরোনামের উপরের ছোট লেখা', '🌿 Natural herbal hair care', 'line'],
            'hero_title' => ['Big title (put *stars* around pink words)', 'বড় শিরোনাম (*তারা* দিলে গোলাপি হবে)', 'Your answer to *hair fall*, the natural way', 'line'],
            'hero_lead' => ['Text under title', 'শিরোনামের নিচের লেখা', 'Organic coconut, black seed, mint, onion, pure sesame, flaxseed and mustard oil, with 10 types of organic oil and 110 other organic herbs, in one bottle.', 'area'],
            'hero_bn' => ['Bangla line', 'বাংলা লাইন', 'চুলের যত্নে প্রাকৃতিক হারবাল হেয়ার অয়েল · সারা বাংলাদেশে ক্যাশ অন ডেলিভারি', 'line'],
            'hero_btn1' => ['Button 1', 'বাটন ১', 'Shop products', 'line'],
            'trust2_big' => ['Trust number', 'ভরসার সংখ্যা', '96%', 'line'],
            'trust2_small' => ['Trust text', 'ভরসার লেখা', 'recommend us', 'line'],
            'hero_badge' => ['Badge on photo', 'ছবির উপর ব্যাজ', '100% natural ingredients', 'line'],
        ],
        'Home: sections / হোম পেজের অংশগুলো' => [
            'products_title' => ['Products title', 'প্রোডাক্ট অংশের শিরোনাম', 'Choose your hair care', 'line'],
            'products_sub' => ['Products text', 'প্রোডাক্ট অংশের লেখা', 'Tap any product to see full details and order.', 'line'],
            'ing_title' => ['Ingredients title', 'উপাদান শিরোনাম', 'Oils and herbs your hair will love', 'line'],
            'ing_text' => ['Ingredients text', 'উপাদান লেখা', 'Every bottle of Therapy Hair Oil is a blend of natural oils and organic herbs. No shortcuts.', 'area'],
            'ing_list' => ['Ingredients, one per line (also the moving strip)', 'উপাদান, প্রতি লাইনে একটা', "Coconut oil\nBlack seed oil\nMint oil\nOnion oil\nPure sesame oil\nFlaxseed oil\nMustard oil\n110 organic herbs", 'list'],
            'feats' => ['4 boxes: Title | text, one per line', '৪টা বক্স: শিরোনাম | লেখা', "Natural ingredients | Oils and herbs from nature, blended with care.\nDelivery all over BD | Inside Dhaka {dhaka}, outside Dhaka {outside}.\nCash on Delivery | Check your parcel, then pay. No advance needed.\nReal support | Call or WhatsApp us anytime at {phone}.", 'list'],
            'combo_title' => ['Combo banner title', 'কম্বো ব্যানার শিরোনাম', 'Hair Oil + Hair Pack Combo', 'line'],
            'combo_text' => ['Combo banner text', 'কম্বো ব্যানার লেখা', 'Oil 2 to 3 times a week, pack once a week. Get both in one order, with FREE delivery.', 'line'],
            'steps' => ['How to order: Title | text, one per line', 'কিভাবে অর্ডার: শিরোনাম | লেখা', "Choose a product | Open any product page and tap \"Order now\".\nGive your address | Name, phone and address. That's all.\nSend on WhatsApp | Your order opens in WhatsApp. Just press send.\nPay on delivery | We confirm, deliver, and you pay cash.", 'list'],
            'fb_pct' => ['Facebook score', 'ফেসবুক স্কোর', '96%', 'line'],
            'fb_line' => ['Facebook score text', 'স্কোরের লেখা', 'of people recommend Jovial Therapy on Facebook', 'line'],
            'fb_small' => ['Facebook small text', 'ছোট লেখা', 'Based on 49 Facebook reviews', 'line'],
            'fb_title' => ['Trust title', 'ভরসার শিরোনাম', 'Trusted by a big family', 'line'],
            'fb_text' => ['Trust text', 'ভরসার লেখা', '{followers} people follow Jovial Therapy by Essha on Facebook. Read real reviews and see real results on our page.', 'area'],
        ],
        'Order form / অর্ডার ফর্ম' => [
            'order_title' => ['Order title', 'অর্ডার শিরোনাম', 'Order on WhatsApp', 'line'],
            'order_text' => ['Order text', 'অর্ডার লেখা', 'Choose products and write your name, phone and address. Your order opens in WhatsApp, just press send. Pay cash when you receive it.', 'area'],
            'order_btn' => ['Order button', 'অর্ডার বাটন', 'Order on WhatsApp', 'line'],
            'order_done' => ['After order text', 'অর্ডারের পরের লেখা', 'Your order is confirmed only after you send the message in WhatsApp. If WhatsApp did not open, tap the green button. / হোয়াটসঅ্যাপে মেসেজ Send করলেই অর্ডার কনফার্ম হবে।', 'area'],
        ],
        'Product pages / প্রোডাক্ট পেজ' => [
            'lp_rate' => ['Rating line', 'রেটিং লাইন', '96% recommend on Facebook', 'line'],
            'lp_btn' => ['Order button (opens the order form)', 'অর্ডার বাটন', 'Order now', 'line'],
            'lp_feats' => ['4 boxes: Title | text', '৪টা বক্স: শিরোনাম | লেখা', "Natural | Oils and herbs from nature.\nCash on Delivery | Pay when you get it.\nAll Bangladesh | Home delivery anywhere.\n{followers} followers | A trusted Facebook brand.", 'list'],
            'disclaimer' => ['Small note at bottom', 'নিচের ছোট নোট', 'Results can vary from person to person. These products are for cosmetic hair care and are not a medical treatment.', 'area'],
        ],
        'Questions (FAQ) / প্রশ্ন-উত্তর' => [
            'faq' => ['Question on one line, answer on the next line, empty line between', 'প্রশ্ন এক লাইনে, উত্তর পরের লাইনে, মাঝে একটা খালি লাইন', "How do I order?\nChoose products, write your name, phone and address and tap \"Order on WhatsApp\". Your order opens in WhatsApp, just press send. You can also call {phone}.\n\nDo you deliver all over Bangladesh?\nYes. We deliver to every district of Bangladesh with Cash on Delivery, including Dhaka, Chattogram, Sylhet, Rajshahi, Khulna, Barishal, Rangpur and Mymensingh.\n\nHow much is the delivery charge?\nInside Dhaka {dhaka} and outside Dhaka {outside}. One delivery charge for the whole order.\n\nDo I need to pay in advance?\nNo. It is Cash on Delivery. You pay when you receive the parcel.\n\nHow soon will I see results?\nEveryone's hair is different. Use the products regularly for a few weeks as shown in \"How to use\". Results can vary from person to person.\n\nIs it safe for all hair types?\nThe products are made with natural ingredients. If you have sensitive skin or allergies, try a small amount on your skin first (patch test). For a medical hair or scalp problem, please see a doctor.", 'faq'],
        ],
        'Footer / নিচের অংশ' => [
            'ftr_about' => ['About text', 'পরিচিতি', 'Natural herbal hair care, made with care in Bangladesh. Loved by {followers} followers on Facebook.', 'area'],
            'ftr_bn' => ['Bangla line', 'বাংলা লাইন', 'জোভিয়াল থেরাপি বাই এশা: প্রাকৃতিক হারবাল হেয়ার কেয়ার। সারা বাংলাদেশে ক্যাশ অন ডেলিভারি।', 'line'],
            'ftr_place' => ['Location', 'ঠিকানা', 'Dhaka, Bangladesh', 'line'],
        ],
    ];
}

function jv_texts(?string $lang = null): array {
    static $c = []; $lang = $lang ?? jv_lang(); if (isset($c[$lang])) return $c[$lang];
    $t = []; foreach (jv_text_groups() as $g) foreach ($g as $k => $f) $t[$k] = $f[2];
    if ($lang === 'bn') { foreach (jv_text_bn_defaults() as $k => $v) if (isset($t[$k])) $t[$k] = $v; $store = 'texts_bn'; } else $store = 'texts';
    foreach ((array)jv_load($store, []) as $k => $v) if (isset($t[$k]) && is_string($v) && trim($v) !== '') $t[$k] = $v;
    return $c[$lang] = $t;
}
// raw text with {placeholders} filled (NOT escaped)
function jv_traw(string $k): string {
    $s = jv_settings();
    return strtr(jv_texts()[$k] ?? '', ['{phone}' => $s['phone'], '{dhaka}' => '৳' . (int)$s['ship_dhaka'], '{outside}' => '৳' . (int)$s['ship_outside'], '{followers}' => $s['followers']]);
}
// escaped text; *word* → <em>word</em>
function jv_t(string $k): string { return preg_replace('/\*([^*]+)\*/', '<em>$1</em>', h(jv_traw($k))); }
function jv_tlines(string $k): array { return array_values(array_filter(array_map('trim', explode("\n", jv_traw($k))), 'strlen')); }
function jv_tpairs(string $k): array { return array_map(function ($l) { $x = array_map('trim', explode('|', $l, 2)); return [$x[0], $x[1] ?? '']; }, jv_tlines($k)); }
function jv_tfaq(): array {
    $out = [];
    foreach (preg_split("/\n\s*\n/", str_replace("\r", '', jv_traw('faq'))) as $b) {
        $l = array_values(array_filter(array_map('trim', explode("\n", trim($b))), 'strlen'));
        if (count($l) >= 2) $out[] = [$l[0], implode(' ', array_slice($l, 1))];
    }
    return $out;
}

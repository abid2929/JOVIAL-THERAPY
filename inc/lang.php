<?php
// v1.9.0 language: Bangla first (default), English on the button. Cookie jv_lang = bn | en.

function jv_lang(): string {
    static $l = null; if ($l !== null) return $l;
    if (defined('JV_ADMIN')) return $l = 'en';
    $q = $_GET['lang'] ?? '';
    if ($q === 'en' || $q === 'bn') {
        $l = $q;
        if (!headers_sent()) setcookie('jv_lang', $l, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
        return $l;
    }
    $c = $_COOKIE['jv_lang'] ?? '';
    return $l = ($c === 'en' ? 'en' : 'bn');
}
function jv_bn(): bool { return jv_lang() === 'bn'; }
// pick text by language (already safe strings written by us)
function L(string $en, string $bn): string { return jv_bn() ? $bn : $en; }
// link to the same page in the other language
function jv_lang_url(string $to): string {
    $u = strtok($_SERVER['REQUEST_URI'] ?? '/', '?'); $q = $_GET; $q['lang'] = $to;
    return $u . '?' . http_build_query($q);
}

// ---- Bangla defaults for Website text (admin can change them under Site text → বাংলা) ----
function jv_text_bn_defaults(): array {
    return [
        'hero_eyebrow' => '🌿 প্রাকৃতিক হারবাল হেয়ার কেয়ার',
        'hero_title' => '*চুল পড়া* রোধে প্রাকৃতিক সমাধান',
        'hero_lead' => 'অর্গানিক নারকেল, কালোজিরা, পুদিনা, পেঁয়াজ, খাঁটি তিল, তিসি ও সরিষার তেলসহ ১০ রকম অর্গানিক তেল আর ১১০টি অর্গানিক ভেষজ, এক বোতলে।',
        'hero_bn' => 'চুলের যত্নে Natural Herbal Hair Oil · সারা বাংলাদেশে Cash on Delivery',
        'hero_btn1' => 'প্রোডাক্ট দেখুন',
        'trust2_big' => '96%',
        'trust2_small' => 'জন রিকমেন্ড করেন',
        'hero_badge' => '১০০% প্রাকৃতিক উপাদান',
        'products_title' => 'আপনার চুলের যত্ন বেছে নিন',
        'products_sub' => 'যেকোনো প্রোডাক্টে চাপ দিয়ে বিস্তারিত দেখুন ও অর্ডার করুন।',
        'ing_title' => 'যে তেল আর ভেষজ আপনার চুল ভালোবাসবে',
        'ing_text' => 'থেরাপি হেয়ার অয়েলের প্রতিটি বোতল প্রাকৃতিক তেল আর অর্গানিক ভেষজের মিশ্রণ। কোনো শর্টকাট নেই।',
        'ing_list' => "নারকেল তেল\nকালোজিরা তেল\nপুদিনা তেল\nপেঁয়াজের তেল\nখাঁটি তিলের তেল\nতিসির তেল\nসরিষার তেল\n১১০টি অর্গানিক ভেষজ",
        'feats' => "প্রাকৃতিক উপাদান | প্রকৃতির তেল আর ভেষজ, যত্ন করে মেশানো।\nসারা দেশে ডেলিভারি | ঢাকার ভিতরে {dhaka}, ঢাকার বাইরে {outside}।\nCash on Delivery | পার্সেল দেখে তারপর টাকা দিন। কোনো অগ্রিম লাগবে না।\nসবসময় পাশে আছি | যেকোনো সময় কল বা WhatsApp করুন {phone} নম্বরে।",
        'combo_title' => 'হেয়ার অয়েল + হেয়ার প্যাক কম্বো',
        'combo_text' => 'সপ্তাহে ২-৩ দিন তেল, সপ্তাহে ১ দিন প্যাক। দুটোই নিন এক অর্ডারে, ডেলিভারি চার্জ ফ্রি।',
        'steps' => "প্রোডাক্ট বেছে নিন | যেকোনো প্রোডাক্ট পেজ খুলে \"অর্ডার করুন\" চাপুন।\nঠিকানা দিন | নাম, ফোন নম্বর আর ঠিকানা। ব্যস, এটুকুই।\nWhatsApp-এ পাঠান | আপনার অর্ডার WhatsApp-এ খুলবে, শুধু Send চাপুন।\nহাতে পেয়ে টাকা দিন | আমরা কনফার্ম করে পাঠাবো, আপনি পেয়ে ক্যাশ দেবেন।",
        'fb_pct' => '96%',
        'fb_line' => 'মানুষ ফেসবুকে Jovial Therapy রিকমেন্ড করেন',
        'fb_small' => '৪৯টি ফেসবুক রিভিউয়ের ভিত্তিতে',
        'fb_title' => 'বড় একটা পরিবারের ভরসা',
        'fb_text' => 'ফেসবুকে {followers} মানুষ Jovial Therapy by Essha ফলো করেন। আমাদের পেজে আসল রিভিউ আর আসল রেজাল্ট দেখুন।',
        'order_title' => 'WhatsApp-এ অর্ডার করুন',
        'order_text' => 'নাম, ফোন নম্বর আর ঠিকানা লিখুন। অর্ডারটা WhatsApp-এ খুলবে, শুধু Send চাপুন। পণ্য হাতে পেয়ে টাকা দিন।',
        'order_btn' => 'WhatsApp-এ অর্ডার করুন',
        'order_done' => 'WhatsApp-এ মেসেজ Send করলেই অর্ডার কনফার্ম হবে। WhatsApp না খুললে সবুজ বাটনে চাপুন।',
        'lp_rate' => 'ফেসবুকে 96% রিকমেন্ড',
        'lp_btn' => 'অর্ডার করুন',
        'lp_feats' => "প্রাকৃতিক | প্রকৃতির তেল আর ভেষজ।\nCash on Delivery | হাতে পেয়ে টাকা দিন।\nসারা বাংলাদেশে | যেকোনো জায়গায় হোম ডেলিভারি।\n{followers} ফলোয়ার | ফেসবুকের ভরসার ব্র্যান্ড।",
        'disclaimer' => 'ফলাফল মানুষভেদে আলাদা হতে পারে। এই পণ্যগুলো চুলের সৌন্দর্য-যত্নের জন্য, কোনো চিকিৎসা নয়।',
        'faq' => "কিভাবে অর্ডার করবো?\nপ্রোডাক্ট বেছে নিন, নাম, ফোন নম্বর আর ঠিকানা লিখে \"WhatsApp-এ অর্ডার করুন\" চাপুন। অর্ডার WhatsApp-এ খুলবে, শুধু Send চাপুন। চাইলে {phone} নম্বরে কলও করতে পারেন।\n\nসারা বাংলাদেশে কি ডেলিভারি দেন?\nহ্যাঁ। ঢাকা, চট্টগ্রাম, সিলেট, রাজশাহী, খুলনা, বরিশাল, রংপুর, ময়মনসিংহসহ বাংলাদেশের সব জেলায় Cash on Delivery-তে পাঠাই।\n\nডেলিভারি চার্জ কত?\nঢাকার ভিতরে {dhaka}, ঢাকার বাইরে {outside}। পুরো অর্ডারে একবারই ডেলিভারি চার্জ।\n\nআগে টাকা দিতে হবে?\nনা। Cash on Delivery। পার্সেল হাতে পেয়ে টাকা দেবেন।\n\nকতদিনে রেজাল্ট পাবো?\nসবার চুল আলাদা। \"ব্যবহারের নিয়ম\" মেনে কয়েক সপ্তাহ নিয়মিত ব্যবহার করুন। ফলাফল মানুষভেদে আলাদা হতে পারে।\n\nসব ধরনের চুলে কি ব্যবহার করা যায়?\nপণ্যগুলো প্রাকৃতিক উপাদানে তৈরি। সেনসিটিভ ত্বক বা অ্যালার্জি থাকলে আগে অল্প একটু ত্বকে লাগিয়ে দেখুন (প্যাচ টেস্ট)। চুল বা মাথার ত্বকের রোগের জন্য ডাক্তার দেখান।",
        'ftr_about' => 'বাংলাদেশে যত্ন করে তৈরি প্রাকৃতিক হারবাল হেয়ার কেয়ার। ফেসবুকে {followers} ফলোয়ারের ভালোবাসা।',
        'ftr_bn' => 'Jovial Therapy by Essha: প্রাকৃতিক হারবাল হেয়ার কেয়ার। সারা বাংলাদেশে Cash on Delivery।',
        'ftr_place' => 'ঢাকা, বাংলাদেশ',
    ];
}

// ---- Bangla for the 4 built-in products (used until the owner writes his own Bangla in admin) ----
function jv_product_bn_defaults(): array {
    return [
        'therapy-hair-oil' => [
            'badge' => 'সিগনেচার',
            'tagline' => 'এক বোতলে ১০টি অর্গানিক তেল আর ১১০টি ভেষজ, চুল পড়া রোধের যত্নে',
            'desc' => 'আমাদের সিগনেচার তেল, বাংলাদেশে তৈরি। Jovial Therapy Hair Oil হলো ১০ রকম অর্গানিক তেলের ধীরে তৈরি হারবাল মিশ্রণ: নারকেল, কালোজিরা, পুদিনা, পেঁয়াজ, খাঁটি তিল, তিসি ও সরিষার তেল, সাথে আরও ১১০টি অর্গানিক ভেষজ। প্রতিটি বোতলের ভেতরে আসল ভেষজ দেখতে পাবেন। সপ্তাহে দুই-তিন দিন আলতো করে মাথায় ম্যাসাজ করলে চুলের যত্ন হয়ে ওঠে আরামের একটা অভ্যাস, আর চুল গোড়া থেকে আগা পর্যন্ত পুষ্টি পায়।',
            'benefits' => "চুল পড়া রোধের যত্নে তৈরি\nমাথার ত্বক ও চুলের গোড়ায় পুষ্টি দেয়\nচুলে প্রাকৃতিক উজ্জ্বলতা ও কোমলতা আনে\nশুষ্ক মাথার ত্বক আরামদায়ক রাখে\n১০০% প্রাকৃতিক, বাংলাদেশে তৈরি",
            'ingredients' => "অর্গানিক নারকেল তেল\nকালোজিরা তেল\nপুদিনা তেল\nপেঁয়াজের তেল\nখাঁটি তিলের তেল\nতিসির তেল\nসরিষার তেল\nআরও ১১০টি অর্গানিক ভেষজ",
            'howto' => "চুল ভাগ করে মাথার ত্বকে অল্প তেল দিন।\nআঙুলের ডগা দিয়ে ৫ থেকে ১০ মিনিট আলতো ম্যাসাজ করুন।\n১ থেকে ২ ঘণ্টা বা সারারাত রেখে দিন।\nহালকা শ্যাম্পু দিয়ে ধুয়ে ফেলুন। সপ্তাহে ২-৩ দিন ব্যবহার করুন।",
        ],
        'herbal-hair-pack' => [
            'tagline' => 'সাপ্তাহিক চুলের যত্নে মিহি হারবাল পাউডার, চুল থাকে ফ্রেশ ও পরিষ্কার',
            'desc' => 'Jovial Herbal Hair Pack হলো মিহি করে গুঁড়ো করা হারবাল পাউডার, সহজে খোলা যায় এমন প্যাঁচ-ঢাকনার জারে। কয়েক চামচ পানির সাথে মিশিয়ে মসৃণ পেস্ট বানান, মাথার ত্বক থেকে চুলের আগা পর্যন্ত লাগান, ২০-৩০ মিনিট রেখে ধুয়ে ফেলুন। সপ্তাহে একদিনের সহজ যত্ন, চুল থাকে পরিষ্কার, হালকা আর ফ্রেশ। পুরো যত্নের জন্য থেরাপি হেয়ার অয়েলের সাথে ব্যবহার করুন।',
            'benefits' => "সাপ্তাহিক যত্নে প্রাকৃতিক হারবাল প্যাক\nচুল থাকে পরিষ্কার, হালকা ও ফ্রেশ\nমেশানো সহজ: শুধু পানি দিন\nথেরাপি হেয়ার অয়েলের সাথে দারুণ মানায়",
            'howto' => "পানির সাথে মিশিয়ে মসৃণ পেস্ট বানান।\nমাথার ত্বক থেকে চুলের আগা পর্যন্ত লাগান।\n২০ থেকে ৩০ মিনিট রেখে দিন।\nভালো করে পানি দিয়ে ধুয়ে ফেলুন। সপ্তাহে ১ দিন ব্যবহার করুন।",
        ],
        'jovial-coconut-oil' => [
            'tagline' => 'কোমল, সুন্দর চুলের জন্য স্বচ্ছ সোনালি নারকেল তেল',
            'desc' => 'Jovial Coconut Oil হলো স্বচ্ছ সোনালি নারকেল তেল, ২৫০ মিলির লম্বা বোতলে, সহজে খোলার ফ্লিপ ক্যাপসহ। প্রতিদিন ব্যবহারের মতো হালকা: মাথার ত্বক আর চুলে অল্প দিলেই শুষ্ক চুল থাকে নরম ও কোমল, ত্বকেও ব্যবহার করা যায়। প্রতিটি ঘরের দরকারি একটা খাঁটি তেল।',
            'benefits' => "শুষ্ক চুল নরম ও কোমল করে\nহালকা, প্রতিদিন ব্যবহার করা যায়\nচুল ও ত্বক দুটোর জন্যই ভালো\nফ্লিপ-ক্যাপ বোতল, পড়ে নষ্ট হয় না",
            'ingredients' => 'নারকেল তেল',
            'howto' => "হাতের তালুতে অল্প তেল নিন।\nমাথার ত্বক ও চুলে ম্যাসাজ করুন।\nএক ঘণ্টা বা সারারাত রেখে ধুয়ে ফেলুন।\nশীতে নারকেল তেল জমে যেতে পারে। হাতে বা গরম পানিতে বোতল একটু গরম করে নিন।",
        ],
        'hair-care-combo' => [
            'badge' => 'ফ্রি ডেলিভারি',
            'size' => 'তেল ১২০ মিলি + প্যাক',
            'tagline' => 'থেরাপি হেয়ার অয়েল + হারবাল হেয়ার প্যাক, ডেলিভারি চার্জ ফ্রি',
            'desc' => 'এক অর্ডারেই Jovial-এর পুরো যত্ন। সপ্তাহে দুই-তিন দিন থেরাপি হেয়ার অয়েল দিয়ে ম্যাসাজ করুন মাথার ত্বকের পুষ্টির জন্য, আর সপ্তাহে একদিন হারবাল হেয়ার প্যাক দিন পরিষ্কার, ফ্রেশ চুলের জন্য। দুটো পণ্য একসাথে কাজ করে, ডেলিভারি একবারই।',
            'benefits' => "দুটো পণ্য এক অর্ডারে\nসহজ সাপ্তাহিক রুটিন: তেল + প্যাক\nসারা বাংলাদেশে ডেলিভারি চার্জ ফ্রি",
            'ingredients' => "১ × থেরাপি হেয়ার অয়েল (১২০ মিলি), ৬০০ টাকা\n১ × হারবাল হেয়ার প্যাক, ২০০ টাকা",
            'howto' => "সপ্তাহে ২-৩ দিন তেল: মাথার ত্বকে ম্যাসাজ করে ১-২ ঘণ্টা বা সারারাত রেখে ধুয়ে ফেলুন।\nসপ্তাহে ১ দিন হেয়ার প্যাক: পানিতে মিশিয়ে ২০-৩০ মিনিট লাগিয়ে রেখে ধুয়ে ফেলুন।",
        ],
        'full-care-combo' => [
            'badge' => 'ফ্রি ডেলিভারি',
            'size' => '৩টা প্রোডাক্ট একসাথে',
            'tagline' => 'Jovial-এর ৩টা প্রোডাক্ট এক সাথে, ডেলিভারি চার্জ ফ্রি',
            'desc' => 'Jovial-এর তিনটা প্রোডাক্ট একসাথে: থেরাপি হেয়ার অয়েল (১২০ মিলি), হারবাল হেয়ার প্যাক আর জোভিয়াল কোকোনাট অয়েল (২৫০ মিলি)। দাম: ৬০০ + ২০০ + ৫৪০ = মোট ১৩৪০ টাকা, আর সারা বাংলাদেশে ডেলিভারি একদম ফ্রি।',
            'benefits' => "এক অর্ডারে ৩টা প্রোডাক্ট: হেয়ার অয়েল, হেয়ার প্যাক, কোকোনাট অয়েল\nসারা বাংলাদেশে ডেলিভারি চার্জ ফ্রি\n৩টা মিলিয়ে মোট ১৩৪০ টাকা, ডেলিভারি চার্জ নেই\nপুরো যত্ন: মাথার তেল, সাপ্তাহিক প্যাক আর প্রতিদিনের নারকেল তেল",
            'ingredients' => "১ × থেরাপি হেয়ার অয়েল (১২০ মিলি), ৬০০ টাকা\n১ × হারবাল হেয়ার প্যাক, ২০০ টাকা\n১ × জোভিয়াল কোকোনাট অয়েল (২৫০ মিলি), ৫৪০ টাকা",
            'howto' => "থেরাপি হেয়ার অয়েল, সপ্তাহে ২-৩ দিন: মাথার ত্বকে ম্যাসাজ করে ১-২ ঘণ্টা বা সারারাত রেখে ধুয়ে ফেলুন।\nহারবাল হেয়ার প্যাক, সপ্তাহে ১ দিন: পানিতে মিশিয়ে ২০-৩০ মিনিট লাগিয়ে ধুয়ে ফেলুন।\nকোকোনাট অয়েল, যেকোনো দিন: শুষ্ক চুলে অল্প দিলে চুল নরম থাকে।",
        ],
    ];
}
const JV_BN_FIELDS = ['badge', 'size', 'tagline', 'desc', 'benefits', 'ingredients', 'howto'];
// Bangla text of one product field: owner's own Bangla, else built-in Bangla (only if he never changed the English), else English
function jv_pbn(array $p, string $f): string {
    if (trim((string)($p[$f . '_bn'] ?? '')) !== '') return (string)$p[$f . '_bn'];
    $bn = jv_product_bn_defaults()[$p['slug']][$f] ?? null;
    if ($bn !== null) {
        foreach (jv_default_products() as $d) if ($d['slug'] === $p['slug']) {
            if (trim(str_replace("\r", '', (string)($p[$f] ?? ''))) === trim((string)($d[$f] ?? ''))) return $bn;
        }
    }
    return (string)($p[$f] ?? '');
}
function jv_products_lang(array $ps): array {
    if (!jv_bn()) return $ps;
    foreach ($ps as $k => $p) foreach (JV_BN_FIELDS as $f) $ps[$k][$f] = jv_pbn($p, $f);
    return $ps;
}

// ---- Bangla for the fixed words on the pages ----
function jv_bn_dict(): array {
    return [
        'Home' => 'হোম', 'Shop' => 'Shop', 'Ingredients' => 'উপাদান', 'How to order' => 'অর্ডারের নিয়ম', 'FAQ' => 'FAQ',
        'Shop now' => 'Shop now', 'Shop products' => 'প্রোডাক্ট দেখুন', 'Facebook followers' => 'ফেসবুক ফলোয়ার', 'recommend us' => 'জন রিকমেন্ড করেন',
        'COD' => 'COD', 'all over Bangladesh' => 'সারা বাংলাদেশে', 'Order now' => 'অর্ডার করুন',
        'Add to cart' => 'কার্টে রাখুন', 'See it, hear it from real people' => 'আসল মানুষের মুখে শুনুন', 'Tap a video to play. Use the speaker button for sound.' => 'ভিডিওতে চাপ দিলে চলবে। সাউন্ডের জন্য স্পিকার বাটন চাপুন।',
        'Official video' => 'অফিসিয়াল ভিডিও', 'Customer review · রিভিউ' => 'কাস্টমার রিভিউ', 'Customer video review' => 'কাস্টমারের ভিডিও রিভিউ',
        'See Therapy Hair Oil' => 'থেরাপি হেয়ার অয়েল দেখুন', 'Read reviews on Facebook' => 'ফেসবুকে রিভিউ পড়ুন', 'What customers say' => 'কাস্টমাররা যা বলেন',
        'recommend us on Facebook' => 'ফেসবুকে রিকমেন্ড করেন', 'Used Jovial? Your review helps others choose.' => 'Jovial ব্যবহার করেছেন? আপনার রিভিউ অন্যদের সাহায্য করবে।',
        '★ Write a review' => '★ রিভিউ লিখুন', 'Facebook reviews' => 'ফেসবুক রিভিউ', 'Be the first to review on our website. ✨' => 'আমাদের সাইটে প্রথম রিভিউটা আপনিই দিন। ✨',
        'Write a review' => 'রিভিউ লিখুন', 'Product' => 'প্রোডাক্ট', 'Your name *' => 'আপনার নাম *', 'Area' => 'এলাকা', 'Your review *' => 'আপনার রিভিউ *',
        'Photo (optional)' => 'ছবি (না দিলেও চলবে)', 'Send review' => 'রিভিউ পাঠান',
        'Reviews show on the website after a quick check. / যাচাই করে সাইটে দেখানো হবে।' => 'যাচাই করে সাইটে দেখানো হবে।',
        'Thank you! 💖' => 'ধন্যবাদ! 💖', 'Your review was sent. It will show here after a quick check.' => 'আপনার রিভিউ পাঠানো হয়েছে। যাচাই করে এখানে দেখানো হবে।',
        'Close' => 'বন্ধ করুন', 'Frequently asked' => 'সাধারণ প্রশ্ন-উত্তর',
        'Your cart' => 'আপনার কার্ট', 'Your cart is empty. / কার্ট খালি।' => 'আপনার কার্ট খালি।', 'Subtotal' => 'সাবটোটাল',
        'Delivery charge is added on the next page.' => 'ডেলিভারি চার্জ পরের পেজে যোগ হবে।', 'Order now · Checkout' => 'অর্ডার করুন →', 'Continue shopping' => 'আরও কিনুন',
        'Designed &amp; developed by' => 'Designed &amp; developed by',
        'We reply on WhatsApp' => 'WhatsApp-এ উত্তর দিই', 'Hi! 👋 How can we help you today?' => 'আসসালামু আলাইকুম! 👋 কিভাবে সাহায্য করতে পারি?',
        '🛒 I want to order' => '🛒 অর্ডার করতে চাই', '💬 I have a question' => '💬 একটা প্রশ্ন আছে', '🚚 Delivery info' => '🚚 ডেলিভারির তথ্য', 'Start chat' => 'চ্যাট শুরু করুন',
        'Choose your hair care' => 'আপনার চুলের যত্ন বেছে নিন', 'Tap a product to see details and order. Cash on Delivery all over Bangladesh.' => 'প্রোডাক্টে চাপ দিয়ে বিস্তারিত দেখুন ও অর্ডার করুন। সারা বাংলাদেশে Cash on Delivery।',
        'Back' => 'ফিরে যান', '· Cash on Delivery' => '· Cash on Delivery', '💵 Pay on delivery' => '💵 হাতে পেয়ে টাকা',
        'Benefits' => 'উপকারিতা', 'How to use' => 'ব্যবহারের নিয়ম', 'Why you will love it' => 'কেন ভালো লাগবে', 'Description' => 'বিবরণ',
        'Your name' => 'আপনার নাম', 'Mobile number *' => 'মোবাইল নম্বর *', 'Full address *' => 'পূর্ণ ঠিকানা *', 'Delivery area *' => 'ডেলিভারি এলাকা *',
        'Inside Dhaka' => 'ঢাকার ভিতরে', 'Outside Dhaka' => 'ঢাকার বাইরে', 'Note (optional)' => 'নোট (না দিলেও চলবে)', 'Your product' => 'আপনার প্রোডাক্ট',
        'Your products' => 'আপনার প্রোডাক্ট', 'Choose products' => 'প্রোডাক্ট বেছে নিন',
        'Delivery charge' => 'ডেলিভারি চার্জ', 'Total (pay on delivery)' => 'মোট (হাতে পেয়ে দেবেন)', 'CASH ON DELIVERY' => 'CASH ON DELIVERY', 'Cash on Delivery' => 'Cash on Delivery',
        '🔒 Your details are only used to deliver your order.' => '🔒 আপনার তথ্য শুধু ডেলিভারির কাজে ব্যবহার হবে।',
        'Almost done!' => 'প্রায় শেষ!', 'Order details saved' => 'অর্ডারের তথ্য সেভ হয়েছে', 'Order ID' => 'অর্ডার আইডি', '· Total' => '· মোট',
        'Press "Send" in WhatsApp' => 'WhatsApp-এ "Send" চাপুন', 'Open WhatsApp &amp; send' => 'WhatsApp খুলে Send করুন', 'Back to home' => 'হোমে ফিরে যান',
        'All of this in one bottle' => 'সবকিছু এক বোতলে', 'See product' => 'প্রোডাক্ট দেখুন',
        '🚚 Delivery charge' => '🚚 ডেলিভারি চার্জ', 'No advance payment. Pay cash when you get the parcel.' => 'কোনো অগ্রিম নেই। পার্সেল হাতে পেয়ে ক্যাশ দিন।',
        '📞 Need help?' => '📞 সাহায্য লাগবে?', 'Cash on Delivery all over Bangladesh ·' => 'সারা বাংলাদেশে Cash on Delivery ·', 'Still have a question? Call' => 'আরও প্রশ্ন আছে? কল করুন',
        'Thank you! Your order is placed.' => 'ধন্যবাদ! আপনার অর্ডার হয়েছে।', 'Order ID:' => 'অর্ডার আইডি:', 'We will call you soon to confirm your order.' => 'অর্ডার কনফার্ম করতে আমরা শীঘ্রই কল করবো।',
        'Message us on WhatsApp' => 'WhatsApp-এ মেসেজ দিন', 'Order on WhatsApp' => 'WhatsApp-এ অর্ডার করুন',
        // attributes
        '@Cart' => 'কার্ট', '@Call us' => 'কল করুন', '@Menu' => 'মেনু', '@Chat on WhatsApp' => 'WhatsApp-এ চ্যাট', '@Full name' => 'পূর্ণ নাম',
        '@House, road, area, thana, district' => 'বাসা, রোড, এলাকা, থানা, জেলা', '@Anything we should know?' => 'আর কিছু জানাতে চান?',
        '@Name' => 'নাম', '@e.g. Mirpur, Dhaka' => 'যেমন: মিরপুর, ঢাকা', '@How did it work for you? / কেমন লাগলো?' => 'কেমন লাগলো?', '@Your rating' => 'আপনার রেটিং',
        '@Less' => 'কম', '@More' => 'বেশি', '@Quantity' => 'পরিমাণ', '@Play / pause' => 'চালু / বন্ধ', '@Sound on / off' => 'সাউন্ড চালু / বন্ধ',
    ];
}
// a few lines that carry a number or price
function jv_bn_patterns(): array {
    return [
        '/^Get the combo · (.+)$/u' => 'কম্বো নিন · $1',
        '/^🚚 Dhaka (\S+) · Outside (\S+)$/u' => '🚚 ঢাকা $1 · বাইরে $2',
        '/^Inside Dhaka (\S+) · Outside Dhaka (\S+)$/u' => 'ঢাকার ভিতরে $1 · ঢাকার বাইরে $2',
        '/^© (\d{4}) (.+)\. All rights reserved\.$/u' => '© $1 $2. সর্বস্বত্ব সংরক্ষিত।',
        '/^Order on WhatsApp · (.+)$/u' => 'WhatsApp-এ অর্ডার · $1',
        '/^(\d+) reviews?$/u' => '$1টি রিভিউ',
        '/^(\d+) reviews? on this website$/u' => 'এই সাইটে $1টি রিভিউ',
    ];
}
// translate the finished page: only whole text pieces and a few attributes are swapped, never links or code
function jv_bn_page(string $html): string {
    $d = jv_bn_dict(); $pt = jv_bn_patterns();
    $tr = function (string $x) use ($d, $pt) {
        $t = trim($x); if ($t === '' || !preg_match('/[A-Za-z]/', $t)) return $x;
        if (isset($d[$t])) return str_replace($t, $d[$t], $x);
        foreach ($pt as $re => $to) if (preg_match($re, $t)) return str_replace($t, preg_replace($re, $to, $t), $x);
        return $x;
    };
    $parts = preg_split('~(<script\b.*?</script>|<style\b.*?</style>|<title>.*?</title>)~is', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $i => $p) {
        if ($i % 2 === 1) continue;
        $p = preg_replace_callback('/>([^<]+)</u', fn($m) => '>' . $tr($m[1]) . '<', $p);
        $p = preg_replace_callback('/\b(placeholder|aria-label|title)="([^"]*)"/u', function ($m) use ($d) { return isset($d['@' . $m[2]]) ? $m[1] . '="' . $d['@' . $m[2]] . '"' : $m[0]; }, $p);
        $parts[$i] = $p;
    }
    return implode('', $parts);
}

// English page: 30% Bangla. The small coloured line above each heading shows in Bangla.
function jv_en_page(string $html): string {
    $m = ['Our products' => 'আমাদের প্রোডাক্ট', 'Complete routine' => 'পুরো যত্ন', 'Watch' => 'ভিডিও', "What's inside" => 'ভেতরে কী আছে', 'What&#039;s inside' => 'ভেতরে কী আছে',
        'Easy ordering' => 'সহজে অর্ডার', 'Reviews' => 'রিভিউ', 'Questions' => 'প্রশ্ন-উত্তর', 'Simple steps' => 'সহজ নিয়ম', "Why you'll love it" => 'কেন ভালো লাগবে', 'Why you&#039;ll love it' => 'কেন ভালো লাগবে',
        'You may also like' => 'আরও দেখুন', 'Cash on Delivery' => 'ক্যাশ অন ডেলিভারি'];
    return preg_replace_callback('/(class="eyebrow[^"]*">)([^<]+)</u', fn($x) => isset($m[trim($x[2])]) ? str_replace('class="eyebrow', 'class="eyebrow eb-bn', $x[1]) . $m[trim($x[2])] . '<' : $x[0], $html);
}

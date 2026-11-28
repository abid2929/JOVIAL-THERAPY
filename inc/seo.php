<?php
// SEO helpers: absolute site URL, Bangla names, JSON-LD (Google rich results) for Bangladesh.
function jv_site_url(): string {
    if (defined('JV_DEMO')) return 'https://abid2929.github.io/JOVIAL-THERAPY';
    $s = jv_settings();
    if (!empty($s['site_url'])) return rtrim($s['site_url'], '/');
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (!$host) return '';
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') ? 'https' : 'http';
    return $scheme . '://' . $host . jv_base();
}
function jv_abs(string $path): string { $b = jv_base(); if ($b !== '' && strpos($path, $b) === 0) $path = substr($path, strlen($b)); return jv_site_url() . '/' . ltrim($path, '/'); }
function jv_bn_name(string $slug): string {
    return ['therapy-hair-oil' => 'জোভিয়াল থেরাপি হেয়ার অয়েল', 'herbal-hair-pack' => 'জোভিয়াল হারবাল হেয়ার প্যাক',
            'jovial-coconut-oil' => 'জোভিয়াল নারিকেল তেল (কোকোনাট অয়েল)', 'hair-care-combo' => 'হেয়ার অয়েল + হেয়ার প্যাক কম্বো'][$slug] ?? '';
}
function jv_bn_num($n): string { return strtr((string)$n, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']); }
function jv_faqs(): array {
    $s = jv_settings();
    return [
        ['How do I order?', 'Fill in the order form with your name, phone and address and tap "Confirm order". You can also order on WhatsApp or call ' . $s['phone'] . '.'],
        ['Do you deliver all over Bangladesh?', 'Yes. We deliver to every district of Bangladesh with Cash on Delivery, including Dhaka, Chattogram, Sylhet, Rajshahi, Khulna, Barishal, Rangpur and Mymensingh.'],
        ['How much is the delivery charge?', 'Inside Dhaka ৳' . (int)$s['ship_dhaka'] . ' and outside Dhaka ৳' . (int)$s['ship_outside'] . '. One delivery charge for the whole order.'],
        ['Do I need to pay in advance?', 'No. It is Cash on Delivery. You pay when you receive the parcel.'],
        ['How soon will I see results?', "Everyone's hair is different. Use the products regularly for a few weeks as shown in \"How to use\". Results can vary from person to person."],
        ['Is it safe for all hair types?', 'The products are made with natural ingredients. If you have sensitive skin or allergies, try a small amount on your skin first (patch test). For a medical hair or scalp problem, please see a doctor.'],
    ];
}
function jv_ld_org(): array {
    $s = jv_settings(); $u = jv_site_url();
    return ['@context' => 'https://schema.org', '@type' => 'OnlineStore', '@id' => $u . '/#store', 'name' => $s['brand'],
        'alternateName' => ['Jovial Therapy', 'জোভিয়াল থেরাপি'], 'url' => $u . '/', 'logo' => $u . '/assets/img/logo-512.png', 'image' => $u . '/assets/img/banner.jpg',
        'description' => 'Natural herbal hair care brand from Bangladesh. Therapy Hair Oil, Herbal Hair Pack and Coconut Oil with Cash on Delivery all over Bangladesh.',
        'telephone' => '+88' . preg_replace('/\D/', '', $s['phone']), 'areaServed' => ['@type' => 'Country', 'name' => 'Bangladesh'],
        'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Dhaka', 'addressCountry' => 'BD'],
        'currenciesAccepted' => 'BDT', 'paymentAccepted' => 'Cash on Delivery',
        'sameAs' => array_values(array_filter([$s['facebook'] ?? '', $s['instagram'] ?? ''])),
        'contactPoint' => ['@type' => 'ContactPoint', 'telephone' => '+88' . preg_replace('/\D/', '', $s['phone']), 'contactType' => 'customer service', 'areaServed' => 'BD', 'availableLanguage' => ['Bengali', 'English']]];
}
function jv_ld_product(array $p): array {
    $s = jv_settings(); $u = jv_site_url(); $url = jv_abs(jv_url($p['slug'])) . '/';
    $ship = function ($rate, $name) { return ['@type' => 'OfferShippingDetails', 'shippingLabel' => $name,
        'shippingRate' => ['@type' => 'MonetaryAmount', 'value' => (int)$rate, 'currency' => 'BDT'],
        'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'BD'],
        'deliveryTime' => ['@type' => 'ShippingDeliveryTime', 'handlingTime' => ['@type' => 'QuantitativeValue', 'minValue' => 0, 'maxValue' => 1, 'unitCode' => 'DAY'], 'transitTime' => ['@type' => 'QuantitativeValue', 'minValue' => 1, 'maxValue' => 5, 'unitCode' => 'DAY']]]; };
    $img = $p['image'] ? jv_abs(jv_img($p['image'])) : $u . '/assets/img/banner.jpg';
    return ['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'] . ($p['size'] ? ' ' . $p['size'] : ''),
        'alternateName' => jv_bn_name($p['slug']), 'image' => [$img], 'description' => $p['desc'], 'sku' => $p['slug'],
        'brand' => ['@type' => 'Brand', 'name' => 'Jovial Therapy'], 'url' => $url,
        'offers' => ['@type' => 'Offer', 'url' => $url, 'priceCurrency' => 'BDT', 'price' => (int)$p['price'], 'availability' => 'https://schema.org/InStock',
            'itemCondition' => 'https://schema.org/NewCondition', 'areaServed' => 'BD', 'seller' => ['@id' => $u . '/#store'],
            'shippingDetails' => [$ship($s['ship_dhaka'], 'Inside Dhaka'), $ship($s['ship_outside'], 'Outside Dhaka')]]];
}
function jv_ld_faq(): array {
    return ['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => ['@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $q[1]]], jv_faqs())];
}
function jv_ld_crumbs(array $items): array {
    $out = []; foreach ($items as $i => [$name, $url]) $out[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $url];
    return ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $out];
}

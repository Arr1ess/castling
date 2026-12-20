<?php
/** Шапка страницы: meta, Open Graph, Twitter, schema.org, шрифты. */
$PAGE = $GLOBALS['PAGE'];
$site = cfg('site_name');
$url  = cfg('app_url') . '/';

$title       = (string)$PAGE['title'];
$description = (string)($PAGE['description'] ?? '');
$canonical   = (string)($PAGE['canonical'] ?? '');
$indexable   = (bool)($PAGE['index'] ?? false);
$isHome      = $canonical === '/';

$canonicalUrl = $canonical !== '' ? url($canonical) : '';
$pageUrl      = $canonicalUrl !== '' ? $canonicalUrl : $url;
$ogImage      = url('assets/og-cover.png');

/* ---------- schema.org ---------- */
$organization = [
    '@type'         => 'EducationalOrganization',
    '@id'           => $url . '#organization',
    'name'          => $site,
    'alternateName' => 'Онлайн-школа шахмат Castling',
    'url'           => $url,
    'logo'          => [
        '@type' => 'ImageObject',
        'url'   => url('assets/icon-512.png'),
        'width' => 512,
        'height' => 512,
    ],
    'image'         => $ogImage,
    'description'   => 'Онлайн-школа шахмат Castling: индивидуальные занятия для детей от 5 лет и взрослых. Бесплатный пробный урок, уроки по 25 и 55 минут, абонементы на 4, 8, 12 и 16 занятий.',
];

if (filter_var(cfg('contact_email'), FILTER_VALIDATE_EMAIL)) {
    $organization['email'] = cfg('contact_email');
}
if (preg_match('~^https?://~i', cfg('telegram_url'))) {
    $organization['sameAs'] = [cfg('telegram_url')];
}
if (cfg('contact_phone') !== '') {
    $organization['telephone'] = cfg('contact_phone');
    $organization['contactPoint'] = [[
        '@type'             => 'ContactPoint',
        'telephone'         => cfg('contact_phone'),
        'contactType'       => 'sales',
        'availableLanguage' => 'ru',
    ]];
}
$organization['areaServed'] = 'Worldwide';

$graph = [
    $organization,
    [
        '@type'      => 'WebSite',
        '@id'        => $url . '#website',
        'url'        => $url,
        'name'       => $site,
        'inLanguage' => 'ru-RU',
        'publisher'  => ['@id' => $url . '#organization'],
    ],
];

if ($indexable) {
    $graph[] = [
        '@type'       => 'WebPage',
        '@id'         => $pageUrl . '#webpage',
        'url'         => $pageUrl,
        'name'        => $title,
        'description' => $description,
        'isPartOf'    => ['@id' => $url . '#website'],
        'about'       => ['@id' => $url . '#organization'],
        'inLanguage'  => 'ru-RU',
        'primaryImageOfPage' => ['@type' => 'ImageObject', 'url' => $ogImage],
    ];
}

if ($indexable && $isHome) {
    $questions = [];
    foreach ($GLOBALS['FAQ'] as [$q, $a]) {
        $questions[] = [
            '@type'          => 'Question',
            'name'           => $q,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => $a],
        ];
    }
    $graph[] = [
        '@type'      => 'FAQPage',
        '@id'        => $url . '#faq',
        'mainEntity' => $questions,
    ];
}

$jsonLd = json_encode(
    ['@context' => 'https://schema.org', '@graph' => $graph],
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);
?>
<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<meta name="robots" content="<?= $indexable ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' ?>">
<meta name="theme-color" content="#6550a0">
<?php if (cfg('google_verification') !== ''): ?>
<meta name="google-site-verification" content="<?= e(cfg('google_verification')) ?>">
<?php endif; ?>
<?php if (cfg('yandex_verification') !== ''): ?>
<meta name="yandex-verification" content="<?= e(cfg('yandex_verification')) ?>">
<?php endif; ?>
<?php if ($canonicalUrl !== ''): ?>
<link rel="canonical" href="<?= e($canonicalUrl) ?>">
<?php endif; ?>

<!-- Open Graph -->
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($site) ?>">
<meta property="og:locale" content="ru_RU">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<?php if ($canonicalUrl !== ''): ?>
<meta property="og:url" content="<?= e($canonicalUrl) ?>">
<?php endif; ?>
<meta property="og:image" content="<?= e($ogImage) ?>">
<meta property="og:image:secure_url" content="<?= e($ogImage) ?>">
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Castling — онлайн-школа шахмат для детей и взрослых">

<!-- Twitter -->
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($title) ?>">
<meta name="twitter:description" content="<?= e($description) ?>">
<meta name="twitter:image" content="<?= e($ogImage) ?>">
<meta name="twitter:image:alt" content="Castling — онлайн-школа шахмат">

<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<?php if ($isHome): ?>
<link rel="preload" href="/assets/chess-scenes.png" as="image" fetchpriority="high">
<?php endif; ?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Caveat:wght@500;600;700&display=swap">
<link rel="stylesheet" href="<?= e(asset('style.css')) ?>">
<script type="application/ld+json"><?= $jsonLd ?></script>
</head>
<body>

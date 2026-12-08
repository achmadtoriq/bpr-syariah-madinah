<meta name="description" content="<?= esc($seo['description'], 'attr') ?>">
<?php if ($seo['private']): ?>
<meta name="robots" content="noindex, nofollow">
<?php else: ?>
<link rel="canonical" href="<?= esc($seo['canonical'], 'attr') ?>">
<meta property="og:locale" content="id_ID">
<meta property="og:site_name" content="BPRS Madinah Lamongan">
<meta property="og:type" content="<?= esc($seo['type'], 'attr') ?>">
<meta property="og:title" content="<?= esc($seo['title'], 'attr') ?>">
<meta property="og:description" content="<?= esc($seo['description'], 'attr') ?>">
<meta property="og:url" content="<?= esc($seo['canonical'], 'attr') ?>">
<meta property="og:image" content="<?= esc($seo['image'], 'attr') ?>">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= esc($seo['title'], 'attr') ?>">
<meta name="twitter:description" content="<?= esc($seo['description'], 'attr') ?>">
<meta name="twitter:image" content="<?= esc($seo['image'], 'attr') ?>">
<script type="application/ld+json"><?= json_encode($seo['structuredData'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<?php endif; ?>

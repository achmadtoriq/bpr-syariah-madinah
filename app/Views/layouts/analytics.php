<?php
$analytics = config('Analytics');
if ($analytics->shouldLoad(ENVIRONMENT, $seo['private'] ?? true, service('request')->getUri()->getHost())):
?>
<script defer src="/assets/js/analytics.js?v=<?= filemtime(FCPATH . 'assets/js/analytics.js') ?>"
    data-measurement-id="<?= esc($analytics->measurementId, 'attr') ?>"
    data-page-url="<?= esc($seo['canonical'], 'attr') ?>"></script>
<?php endif; ?>

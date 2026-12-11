<?php
// The shared website runtime retains each admin module's scripts and editor assets.
echo view('layouts/main', [
    'title' => $title ?? 'Dashboard | Madinah',
    'seo' => !empty($seo) ? $seo : \App\Libraries\SeoMetadata::build(uri_string(), [], true),
    'pageView' => $pageView ?? '',
    'adminWorkspace' => true,
    'header' => $header ?? view('layouts/header_dashboard', ['pageView' => $pageView ?? '']),
    'content' => '<div class="' . (($pageView ?? '') === 'dashboard/home' ? 'db-admin-home' : 'db-admin-page') . '"' . (($pageView ?? '') === 'dashboard/home' ? '' : ' id="dashboard-content"') . '>' . ($content ?? '') . '</div>',
    'footer' => '</div>',
]);

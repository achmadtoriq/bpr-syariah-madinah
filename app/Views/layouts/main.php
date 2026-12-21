<!DOCTYPE html>
<html lang="id" x-data="{ open: false }" class="scroll-smooth">

<head>
    <meta charset="UTF-8">
    <title><?= esc($title ?? 'BPRS Madinah Lamongan - Perbankan Syariah Terpercaya') ?></title>
    <?= view('layouts/seo', ['seo' => $seo ?? \App\Libraries\SeoMetadata::build(uri_string())]) ?>
    <?= view('layouts/analytics', ['seo' => $seo ?? []]) ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="/assets/icon_madinah.ico" rel="shortcut icon" type="image/x-icon">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet" media="print" onload="this.onload=null;this.media='all'">
    <noscript>
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600&display=swap" rel="stylesheet">
    </noscript>

    <?php if (in_array($pageView ?? '', ['dashboard/upload', 'dashboard/managemen/main', 'dashboard/managemen/photo'], true)): ?>
    <link href="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/cropperjs@1.5.13/dist/cropper.min.js" defer></script>
    <?php endif; ?>

    <?php if (in_array($pageView ?? '', ['dashboard/upload', 'dashboard/artikel/artikel', 'dashboard/managemen/main', 'dashboard/Dokumen/docsList'], true)): ?>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js" defer></script>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js" defer></script>
    <?php endif; ?>

    <?php if (($pageView ?? '') === 'main/home'): ?>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>
    <?php endif; ?>

    <script src="https://unpkg.com/alpinejs" defer></script>
    <link rel="stylesheet" href="/assets/vendor/fontawesome/css/all.min.css">

    <?php if (($pageView ?? '') === 'dashboard/artikel/artikel'): ?>
    <link rel="stylesheet" href="/assets/ckeditor5-46.0.0/ckeditor5/ckeditor5.css">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?= filemtime(FCPATH . 'assets/css/style.css') ?>">
    <?php if (($pageView ?? '') === 'main/home'): ?>
    <link rel="stylesheet" href="/assets/css/home.css?v=<?= is_file(FCPATH . 'assets/css/home.css') ? filemtime(FCPATH . 'assets/css/home.css') : '1' ?>">
    <script src="/assets/js/home-slideshow.js?v=<?= is_file(FCPATH . 'assets/js/home-slideshow.js') ? filemtime(FCPATH . 'assets/js/home-slideshow.js') : '1' ?>" defer></script>
    <?php endif; ?>
    <?php if (empty($adminWorkspace)): ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/navigation.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/navigation.css') ?>">
    <?php endif; ?>
    <?php if (!empty($adminWorkspace)): ?>
    <link rel="stylesheet" href="/assets/css/dashboard.css?v=<?= filemtime(FCPATH . 'assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="/assets/css/dashboard-modules.css?v=<?= filemtime(FCPATH . 'assets/css/dashboard-modules.css') ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="/assets/css/whatsapp-contact.css?v=<?= filemtime(FCPATH . 'assets/css/whatsapp-contact.css') ?>">
    <script src="/assets/js/whatsapp-contact.js?v=<?= filemtime(FCPATH . 'assets/js/whatsapp-contact.js') ?>" defer></script>
    <?php if (in_array($pageView ?? '', ['dashboard/complaints/detail', 'dashboard/wbs/detail'], true)): ?>
    <script src="/assets/js/complaint-update.js?v=<?= filemtime(FCPATH . 'assets/js/complaint-update.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (in_array($pageView ?? '', ['main/complaints', 'main/wbs/index'], true)): ?>
    <link rel="stylesheet" href="/assets/css/complaints.css?v=<?= filemtime(FCPATH . 'assets/css/complaints.css') ?>">
    <script src="/assets/js/complaint-tabs.js?v=<?= filemtime(FCPATH . 'assets/js/complaint-tabs.js') ?>" defer></script>
    <script src="/assets/js/complaint-attachment.js?v=<?= filemtime(FCPATH . 'assets/js/complaint-attachment.js') ?>" defer></script>
    <script src="/assets/js/complaint-form.js?v=<?= filemtime(FCPATH . 'assets/js/complaint-form.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (str_starts_with($pageView ?? '', 'dashboard/users/') || str_starts_with($pageView ?? '', 'dashboard/careers/')): ?>
    <script src="/assets/js/user-management.js?v=<?= filemtime(FCPATH . 'assets/js/user-management.js') ?>" defer></script>
    <?php endif; ?>
    <?php if (in_array($pageView ?? '', ['main/karir', 'main/career_detail'], true)): ?>
    <link rel="stylesheet" href="<?= base_url('assets/css/career.css') ?>?v=<?= filemtime(FCPATH . 'assets/css/career.css') ?>">
    <?php endif; ?>
    <?php if (($pageView ?? '') === 'main/wbs/index'): ?>
    <link rel="stylesheet" href="/assets/css/wbs.css?v=<?= filemtime(FCPATH . 'assets/css/wbs.css') ?>">
    <script src="/assets/js/wbs.js?v=<?= filemtime(FCPATH . 'assets/js/wbs.js') ?>" defer></script>
    <?php endif; ?>
</head>

<body class="w-full" x-data="modalHandler()">
    <!-- ✅ HEADER -->
    <?php echo $header ?? '' ?>

    <!-- ✅ MAIN CONTENT -->
    <?= $content ?? '' ?>

    <!-- ✅ FOOTER -->
    <?= $footer ?? '' ?>

    <!-- Alpine & AOS Initialization Component -->
    <script>
        const initAOS = () => {
            if (window.AOS) {
                AOS.init({
                    duration: 800,
                    easing: 'ease-out-cubic',
                    once: false,      // Animation triggers smoothly as user scrolls up and down
                    mirror: true,     // Elements animate out when scrolling past them
                    offset: 80,       // Trigger offset in px
                });
                AOS.refresh();
            }
        };

        document.addEventListener('DOMContentLoaded', initAOS);
        window.addEventListener('load', initAOS);
        window.addEventListener('resize', () => {
            if (window.AOS) AOS.refresh();
        });

        document.addEventListener('DOMContentLoaded', () => {
            if (window.jQuery && jQuery.fn.select2) {
                jQuery('[data-select2]').each(function() {
                    const select = jQuery(this);

                    if (select.hasClass('select2-hidden-accessible')) {
                        return;
                    }

                    select.select2({
                        width: '100%',
                        placeholder: select.data('placeholder') || 'Pilih opsi',
                        allowClear: select.data('allow-clear') === true || select.data('allow-clear') === 'true',
                    });

                    select.on('select2:select select2:clear', function() {
                        this.dispatchEvent(new Event('change', {
                            bubbles: true
                        }));
                    });
                });
            }
        });

        function modalHandler() {
            return {
                show: false,
                modalData: {
                    title: '',
                    desc: '',
                    features: [],
                    benefit: [],
                    ketentuan: [],
                    custom: {}
                },
                openModal(data) {
                    this.modalData = data;
                    this.show = true;
                },
                closeModal() {
                    this.show = false;
                }
            };
        }
    </script>
    <style>
        .select2-container .select2-selection--single {
            min-height: 40px;
            border-color: #cbd5e1;
            border-radius: 0.375rem;
            display: flex;
            align-items: center;
        }

        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #0f172a;
            font-size: 0.875rem;
            line-height: 40px;
            padding-left: 0.75rem;
        }

        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 40px;
        }

        .select2-dropdown {
            border-color: #cbd5e1;
            border-radius: 0.5rem;
            overflow: hidden;
        }

        .select2-search--dropdown .select2-search__field {
            border-color: #cbd5e1;
            border-radius: 0.375rem;
            outline: none;
        }

        .select2-container--default .select2-results__option--highlighted.select2-results__option--selectable {
            background-color: #2563eb;
        }
    </style>
    <?php if (empty($adminWorkspace) && ($pageView ?? '') !== 'main/wbs/index'): ?>
    <?= view('layouts/whatsapp') ?>
    <?php endif; ?>
</body>

</html>

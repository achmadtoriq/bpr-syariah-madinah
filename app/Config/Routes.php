<?php

use App\Controllers\AboutUsController;
use App\Controllers\AuthController;
use App\Controllers\BeritaController;
use App\Controllers\ContactUsController;
use App\Controllers\DashboardController;
use App\Controllers\DocsController;
use App\Controllers\GaleriController;
use App\Controllers\Home;
use App\Controllers\KarirController;
use App\Controllers\ManagemenController;
use App\Controllers\NewsController;
use App\Controllers\ProdukController;
use App\Controllers\SitemapController;
use App\Controllers\UploadController;
use App\Controllers\InboxController;
use App\Controllers\ComplaintsController;
use App\Controllers\AdminComplaintsController;
use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
/** Landing Route */
$routes->get('/', [Home::class, 'index']);
$routes->get('sitemap.xml', [SitemapController::class, 'index']);

/* Tentang Kami */
$routes->get('/profil', [AboutUsController::class, 'index']);
$routes->get('/managemen', [AboutUsController::class, 'managemen']);
$routes->get('/struktur_organisasi', [AboutUsController::class, 'struktur']);
$routes->get('/awards', [AboutUsController::class, 'awards']);
$routes->get('/keuangan', [AboutUsController::class, 'laporan']);
$routes->get('/piagam', [AboutUsController::class, 'piagam']);

/* Produk Kami */
$routes->get('/tabungan', [ProdukController::class, 'index']);
$routes->get('/deposito', [ProdukController::class, 'deposito']);
$routes->get('/pembiayaan', [ProdukController::class, 'pembiayaan']);
$routes->get('/pelayanan', [ProdukController::class, 'pelayanan']);

$routes->get('/galeri', [GaleriController::class, 'index']);
$routes->get('/api/galeri_all', [GaleriController::class, 'getImages']);
$routes->get('/berita', [BeritaController::class, 'index']);
$routes->get('/berita/(:segment)', [BeritaController::class, 'detail']);
$routes->get('/karir', [KarirController::class, 'index']);
$routes->get('karir/(:num)', [KarirController::class, 'detail']);
$routes->get('/hubungi_kami', [ContactUsController::class, 'index']);
$routes->get('pengaduan', [ComplaintsController::class, 'index'], ['filter' => 'csrf']);
$routes->post('pengaduan', [ComplaintsController::class, 'store'], ['filter' => 'complaintcsrf']);
$routes->post('pengaduan/tautan', [ComplaintsController::class, 'resendLink'], ['filter' => 'complaintcsrf:recovery']);
$routes->get('pengaduan/csrf', [ComplaintsController::class, 'csrf'], ['filter' => 'csrf']);
$routes->get('pengaduan/lacak/(:segment)', [ComplaintsController::class, 'track']);
$routes->get('whistleblowing-system', [\App\Controllers\WbsController::class, 'index'], ['filter' => 'csrf']);
$routes->post('whistleblowing-system', [\App\Controllers\WbsController::class, 'store'], ['filter' => 'wbscsrf']);
$routes->get('whistleblowing-system/csrf', [\App\Controllers\WbsController::class, 'csrf'], ['filter' => 'csrf']);
$routes->get('whistleblowing-system/lacak/(:segment)', [\App\Controllers\WbsController::class, 'track']);
$routes->group('admin/karir', ['filter' => 'auth:career-admin'], static function ($routes) {
    $routes->get('/', [\App\Controllers\AdminCareersController::class, 'index']);
    $routes->get('tambah', [\App\Controllers\AdminCareersController::class, 'create']);
    $routes->get('(:num)/edit', [\App\Controllers\AdminCareersController::class, 'edit']);
    $routes->post('/', [\App\Controllers\AdminCareersController::class, 'store'], ['filter' => 'csrf']);
    $routes->post('(:num)', [\App\Controllers\AdminCareersController::class, 'update'], ['filter' => 'csrf']);
});

$routes->get('admin/audit-log', [\App\Controllers\AdminAuditLogController::class, 'index'], ['filter' => 'auth:user-admin']);
$routes->group('admin/users', ['filter' => 'auth:user-admin'], static function ($routes) {
    $routes->get('/', [\App\Controllers\AdminUsersController::class, 'index']);
    $routes->get('riwayat-login', [\App\Controllers\AdminUsersController::class, 'history']);
    $routes->get('(:num)', [\App\Controllers\AdminUsersController::class, 'detail']);
    $routes->post('/', [\App\Controllers\AdminUsersController::class, 'create'], ['filter' => 'csrf']);
    $routes->post('(:num)/status', [\App\Controllers\AdminUsersController::class, 'status'], ['filter' => 'csrf']);
    $routes->post('(:num)/akses', [\App\Controllers\AdminUsersController::class, 'permissions'], ['filter' => 'csrf']);
    $routes->post('(:num)/hapus', [\App\Controllers\AdminUsersController::class, 'delete'], ['filter' => 'csrf']);
    $routes->post('(:num)/password', [\App\Controllers\AdminUsersController::class, 'resetPassword'], ['filter' => 'csrf']);
});

$routes->group('admin/wbs', ['filter' => 'wbsaccess'], static function ($routes) {
    $routes->get('/', [\App\Controllers\AdminWbsController::class, 'index']);
    $routes->get('(:num)', [\App\Controllers\AdminWbsController::class, 'detail']);
    $routes->get('(:num)/lampiran', [\App\Controllers\AdminWbsController::class, 'attachment']);
    $routes->post('(:num)', [\App\Controllers\AdminWbsController::class, 'update'], ['filter' => 'csrf']);
});

$routes->group('admin/pengaduan', ['filter' => 'auth:complaints'], static function ($routes) {
    $routes->get('/', [AdminComplaintsController::class, 'index']);
    $routes->get('(:num)', [AdminComplaintsController::class, 'detail']);
    $routes->get('(:num)/lampiran-email/(:num)', [AdminComplaintsController::class, 'emailAttachment']);
    $routes->get('(:num)/lampiran', [AdminComplaintsController::class, 'attachment']);
    $routes->post('(:num)', [AdminComplaintsController::class, 'update'], ['filter' => 'csrf']);
    $routes->post('(:num)/tautan', [AdminComplaintsController::class, 'renewLink'], ['filter' => 'csrf']);
});


/** Login Route */
$routes->get('/login', [AuthController::class, 'login'], ['filter' => 'guest']);
$routes->post('/login', [AuthController::class, 'attemptLogin'], ['filter' => ['guest', 'csrf']]);
$routes->get('/logout', [AuthController::class, 'logout']);

$routes->get('akun/password', [\App\Controllers\AccountPasswordController::class, 'index'], ['filter' => 'auth']);
$routes->post('akun/password', [\App\Controllers\AccountPasswordController::class, 'update'], ['filter' => ['auth', 'csrf']]);

/** Dashboard Route */
$routes->get('dashboard', [DashboardController::class, 'index'], ['filter' => 'auth']);
$routes->group('/', ['filter' => 'auth:website'], static function($routes) {

    $routes->get('upload', [UploadController::class, 'index']);
    $routes->post('upload/proses', [UploadController::class, 'proses']);
    $routes->post('upload/update/(:num)', [UploadController::class, 'update'], ['filter' => 'auth']);
    $routes->delete('upload/delete/(:num)', [UploadController::class, 'delete']);

    $routes->get('artikel-list', [NewsController::class, 'index']);
    $routes->get('artikel', [NewsController::class, 'create']);
    $routes->post('artikel/store', [NewsController::class, 'store']);
    $routes->post('artikel/upload-image', [NewsController::class, 'uploadImage']);
    $routes->get('artikel/(:segment)', [NewsController::class, 'show']);

    $routes->get('docs', [DocsController::class, 'index']);
    $routes->get('docs-upload/refresh', [DocsController::class, 'table']);
    $routes->post('docs-upload/store', [DocsController::class, 'store']);
    $routes->delete('docs-upload/delete/(:num)', [DocsController::class, 'delete']);

    $routes->get('managemen-list', [ManagemenController::class, 'index']);
    $routes->get('managemen-form', [ManagemenController::class, 'create']);
    $routes->get('managemen/(:num)/foto', [ManagemenController::class, 'editPhoto']);
    $routes->post('managemen/(:num)/foto', [ManagemenController::class, 'updatePhoto'], ['filter' => 'csrf']);
    $routes->post('managemen/store', [ManagemenController::class, 'store'], ['filter' => 'csrf']);
    $routes->delete('managemen/delete/(:num)', [ManagemenController::class, 'delete']);

    /* Email Inbox */
    $routes->get('inbox', [InboxController::class, 'index']);
    $routes->get('inbox/detail/(:num)', [InboxController::class, 'detail']);
    $routes->get('inbox/download/(:num)', [InboxController::class, 'downloadAttachment']);
    $routes->get('inbox/download-bulk', [InboxController::class, 'downloadBulkAttachments']);
    $routes->post('inbox/download-bulk', [InboxController::class, 'downloadBulkAttachments']);
    $routes->post('inbox/sync', [InboxController::class, 'sync']);
    $routes->delete('inbox/delete/(:num)', [InboxController::class, 'delete']);
});

$routes->set404Override('\App\Controllers\ErrorsController::notFound');

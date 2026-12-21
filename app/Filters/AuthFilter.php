<?php

namespace App\Filters;

use App\Libraries\UserAuthentication;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class AuthFilter implements FilterInterface
{
    private ?array $auditActor = null;
    public function before(RequestInterface $request, $arguments = null)
    {
        $this->auditActor = null;
        $auth = new UserAuthentication();
        $user = $request instanceof IncomingRequest ? $auth->authenticate($request) : null;
        $response = service('response')->setHeader('Cache-Control', 'private, no-store');
        if (!$user) {
            $auth->clear();
            if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
                return $response->setStatusCode(401)->setJSON(['message' => 'Sesi berakhir atau akun tidak aktif. Silakan login ulang.']);
            }
            return redirect()->to('/login')->withCookies();
        }
        $this->auditActor = $user;
        foreach (['website' => 'can_manage_website', 'complaints' => 'can_manage_complaints'] as $module => $field) {
            if (in_array($module, $arguments ?? [], true) && empty($user['can_manage_users']) && !($user[$field] ?? true)) {
                return $response->setStatusCode(403)->setBody('Anda tidak memiliki akses ke modul ini.');
            }
        }
        if (in_array('career-admin', $arguments ?? [], true)
            && (empty($user['can_manage_users']) || !in_array(strtolower($user['username']), ['admin', 'superadmin'], true))) {
            return $response->setStatusCode(403)->setBody('Pengelolaan Karir hanya untuk admin dan superadmin.');
        }
        if (in_array('user-admin', $arguments ?? [], true) && empty($user['can_manage_users'])) {
            return $response->setStatusCode(403)->setBody('Akses Manajemen User hanya untuk admin utama.');
        }
        if (in_array('wbs', $arguments ?? [], true) && empty($user['can_manage_wbs'])) {
            return $response->setStatusCode(403)->setBody('Akses WBS hanya untuk pengelola yang ditunjuk.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $response->setHeader('Cache-Control', 'private, no-store');
        if ($this->auditActor && $request instanceof IncomingRequest) {
            \App\Libraries\ActivityAuditLog::record($request, $this->auditActor, $response->getStatusCode());
        }
    }
}

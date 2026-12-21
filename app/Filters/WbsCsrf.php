<?php

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

class WbsCsrf extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        try {
            service('security')->verify($request);
        } catch (SecurityException $exception) {
            service('security')->generateHash();
            // Do not copy sensitive report contents into flash/session storage.
            return redirect()->to(base_url('whistleblowing-system') . '#form-wbs')->withCookies()
                ->with('wbs_error', 'Sesi keamanan telah diperbarui. Isi kembali laporan dan pilih ulang lampiran.');
        }
    }
}

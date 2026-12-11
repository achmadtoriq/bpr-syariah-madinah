<?php

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\Security\Exceptions\SecurityException;

/** Reject invalid submissions while allowing the public form to recover safely. */
class ComplaintCsrf extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!$request instanceof IncomingRequest) {
            return null;
        }
        try {
            service('security')->verify($request);
        } catch (SecurityException $exception) {
            service('security')->generateHash();
            $recovery = in_array('recovery', $arguments ?? [], true);
            $target = $recovery ? preg_replace('~/tautan/?$~', '', current_url()) . '#pantau-pengaduan' : current_url() . '#form-pengaduan';
            return redirect()->to($target)
                ->with('_ci_old_input', ['get' => [], 'post' => array_intersect_key(
                    $request->getPost(), array_flip(['name', 'email', 'phone', 'category', 'subject', 'message', 'consent', 'recovery_ticket', 'recovery_email'])
                )])
                ->with($recovery ? 'complaint_recovery_error' : 'complaint_error', $recovery ? 'Sesi keamanan formulir telah diperbarui. Silakan kirim ulang permintaan Anda.' : 'Sesi keamanan formulir telah diperbarui. Periksa data Anda lalu kirim kembali. Jika ada lampiran, pilih ulang berkasnya.')
                ->withCookies();
        }
        return null;
    }
}

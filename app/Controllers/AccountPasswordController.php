<?php

namespace App\Controllers;

use App\Libraries\UserAuthentication;
use App\Libraries\UserManagement;
use App\Models\UserModel;

class AccountPasswordController extends BaseController
{
    public function index()
    {
        helper('form');
        return $this->render_dashboard('dashboard/users/change_password', ['title' => 'Ubah Password']);
    }

    public function update()
    {
        $id = (int) session('user_id');
        if (!service('throttler')->check('change-password-user-' . $id, 5, 900)) {
            return redirect()->to(base_url('akun/password'))->with('error', 'Terlalu banyak percobaan. Silakan coba kembali dalam 15 menit.');
        }
        if (!$this->validateData($this->request->getPost(), [
            'current_password' => 'required|max_length[1024]',
            'password' => 'required|min_length[12]|max_length[72]',
            'password_confirm' => 'required|matches[password]',
        ])) return redirect()->to(base_url('akun/password'))->with('error', 'Lengkapi password saat ini dan konfirmasi password baru (minimal 12 karakter).');
        try {
            (new UserManagement())->changeOwnPassword($id, (string) $this->request->getPost('current_password'), (string) $this->request->getPost('password'));
            $user = (new UserModel())->find($id);
            (new UserAuthentication())->login($this->request, $user);
            return redirect()->to(base_url('dashboard'))->withCookies()->with('success', 'Password berhasil diubah. Gunakan password baru untuk login berikutnya.');
        } catch (\DomainException $exception) {
            return redirect()->to(base_url('akun/password'))->with('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            log_message('error', 'Perubahan password pribadi gagal ({type}).', ['type' => get_class($exception)]);
            return redirect()->to(base_url('akun/password'))->with('error', 'Password belum berubah. Silakan coba kembali.');
        }
    }
}

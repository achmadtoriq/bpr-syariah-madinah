<?php

namespace App\Controllers;

use App\Libraries\UserActivity;
use App\Libraries\UserAuthentication;
use App\Models\UserModel;

class AuthController extends BaseController
{
    public function login()
    {
        helper('form');
        $this->response->setHeader('Cache-Control', 'private, no-store');
        return $this->render_dashboard('auth/login', ['title' => 'Login Page'], true);
    }

    public function attemptLogin()
    {
        $model = new UserModel();
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $activity = new UserActivity();
        try {
            $ipAllowed = service('throttler')->check('login-ip-' . hash('sha256', $this->request->getIPAddress()), 60, 900);
            $userAllowed = service('throttler')->check('login-account-' . hash('sha256', strtolower($username)), 10, 900);
            if (!$ipAllowed || !$userAllowed) {
                $activity->loginEvent($this->request, 'blocked', $username);
                return redirect()->to('/login')->withCookies()->with('error', 'Terlalu banyak percobaan login. Silakan coba lagi dalam 15 menit.');
            }
            $user = strlen($username) <= 100 ? $model->where('username', $username)->first() : null;
            if (!$user || strlen($password) > 1024 || !password_verify($password, $user['password'])) {
                $activity->loginEvent($this->request, 'failed', $username, $user ? (int) $user['id'] : null);
                return redirect()->to('/login')->withCookies()->with('error', 'Username atau password tidak sesuai, atau akun tidak aktif.');
            }
            if (empty($user['is_active'])) {
                $activity->loginEvent($this->request, 'inactive', $username, (int) $user['id']);
                return redirect()->to('/login')->withCookies()->with('error', 'Username atau password tidak sesuai, atau akun tidak aktif.');
            }
            $activity->loginEvent($this->request, 'success', $user['username'], (int) $user['id']);
            $model->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
            (new UserAuthentication())->login($this->request, $user);
            return redirect()->to(!empty($user['password_change_recommended']) ? '/akun/password' : '/dashboard')->withCookies();
        } catch (\Throwable $exception) {
            log_message('error', 'Login belum tersedia ({type}).', ['type' => get_class($exception)]);
            return redirect()->to('/login')->withCookies()->with('error', 'Login belum tersedia. Silakan coba kembali.');
        }
    }

    public function logout()
    {
        $auth = new UserAuthentication();
        $user = $auth->authenticate($this->request);
        if ($user) {
            try {
                (new UserActivity())->loginEvent($this->request, 'logout', $user['username'], (int) $user['id']);
            } catch (\Throwable $exception) {
                log_message('error', 'Pencatatan logout gagal ({type}).', ['type' => get_class($exception)]);
            }
        }
        $auth->clear();
        session()->destroy();
        return redirect()->to('/login')->withCookies();
    }
}

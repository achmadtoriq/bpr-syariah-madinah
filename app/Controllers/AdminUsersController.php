<?php

namespace App\Controllers;

use App\Libraries\UserManagement;
use App\Libraries\UserAuthentication;
use App\Models\UserModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminUsersController extends BaseController
{
    private const FIELDS = 'id,username,is_active,can_manage_users,can_manage_wbs,can_manage_complaints,can_manage_website,last_login_at,password_change_recommended';

    public function index()
    {
        helper('form');
        $query = mb_substr(trim((string) $this->request->getGet('q')), 0, 60);
        $model = (new UserModel())->select(self::FIELDS);
        if ($query !== '') $model->like('username', $query);
        $users = $model->orderBy('id', 'ASC')->paginate(20);
        $db = db_connect();
        $counts = ['total' => $db->table('users')->countAllResults(), 'active' => $db->table('users')->where('is_active', true)->countAllResults(), 'wbs' => $db->table('users')->where('is_active', true)->where('can_manage_wbs', true)->countAllResults()];
        return $this->render_dashboard('dashboard/users/index', ['title' => 'Manajemen User', 'users' => $users, 'pager' => $model->pager, 'query' => $query, 'counts' => $counts]);
    }

    public function detail(int $id)
    {
        helper('form');
        $user = (new UserModel())->select(self::FIELDS)->find($id);
        if (!$user) throw PageNotFoundException::forPageNotFound();
        $audits = \App\Libraries\ActivityAuditLog::visible(db_connect()->table('user_management_audits'))->where('target_id', $id)->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        $events = \App\Libraries\ActivityAuditLog::visible(db_connect()->table('user_login_events'), 'user_id', 'username')->where('user_id', $id)->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit(20)->get()->getResultArray();
        return $this->render_dashboard('dashboard/users/detail', ['title' => 'Akun ' . $user['username'], 'account' => $user, 'audits' => $audits, 'events' => $events]);
    }

    public function history()
    {
        $username = mb_substr(trim((string) $this->request->getGet('username')), 0, 100);
        $event = (string) $this->request->getGet('event');
        $events = ['success' => 'Login berhasil', 'failed' => 'Login gagal', 'inactive' => 'Akun nonaktif', 'blocked' => 'Dibatasi', 'logout' => 'Logout'];
        if (!isset($events[$event])) $event = '';
        $builder = \App\Libraries\ActivityAuditLog::visible(db_connect()->table('user_login_events'), 'user_id', 'username');
        if ($username !== '') $builder->like('username', $username);
        if ($event !== '') $builder->where('event', $event);
        $page = max(1, (int) $this->request->getGet('page'));
        $total = $builder->countAllResults(false);
        $page = min($page, max(1, (int) ceil($total / 30)));
        $logs = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit(30, ($page - 1) * 30)->get()->getResultArray();
        return $this->render_dashboard('dashboard/users/history', compact('username', 'event', 'events', 'page', 'total', 'logs') + ['title' => 'Riwayat Login']);
    }

    private function runChange(string $action, ?int $id, array $input)
    {
        try {
            $target = (new UserManagement())->change((int) session('user_id'), $action, $id, $input);
            if ($action === 'delete') return redirect()->to(base_url('admin/users'))->with('success', 'User berhasil dihapus. Riwayat aktivitas tetap tersimpan.');
            if ($target === (int) session('user_id') && $action !== 'create') {
                (new UserAuthentication())->clear();
                return redirect()->to('/login')->withCookies()->with('error', 'Perubahan akun tersimpan. Silakan login kembali dengan kredensial terbaru.');
            }
            return redirect()->to(base_url('admin/users/' . $target))->with('success', 'Perubahan akun berhasil disimpan.');
        } catch (\DomainException $exception) {
            return redirect()->to(base_url('admin/users' . ($id ? '/' . $id : '')))->with('error', $exception->getMessage());
        } catch (\Throwable $exception) {
            log_message('error', 'Pengelolaan akun gagal ({type}).', ['type' => get_class($exception)]);
            return redirect()->to(base_url('admin/users' . ($id ? '/' . $id : '')))->with('error', 'Perubahan belum tersimpan. Silakan coba kembali.');
        }
    }

    public function create()
    {
        if (!$this->validateData($this->request->getPost(), ['username' => 'required|regex_match[/^[a-zA-Z0-9._-]{3,60}$/]', 'password' => 'required|min_length[12]|max_length[72]', 'password_confirm' => 'required|matches[password]', 'can_manage_users' => 'required|in_list[0,1]', 'can_manage_wbs' => 'required|in_list[0,1]', 'can_manage_complaints' => 'permit_empty|in_list[0,1]', 'can_manage_website' => 'permit_empty|in_list[0,1]'])) {
            return redirect()->to(base_url('admin/users'))->with('error', 'Periksa username, hak akses, dan konfirmasi password (minimal 12 karakter).');
        }
        return $this->runChange('create', null, $this->request->getPost(['username', 'password', 'can_manage_users', 'can_manage_wbs', 'can_manage_complaints', 'can_manage_website']));
    }

    public function status(int $id)
    {
        if (!$this->validateData($this->request->getPost(), ['is_active' => 'required|in_list[0,1]'])) return redirect()->to(base_url('admin/users/' . $id))->with('error', 'Status akun tidak valid.');
        return $this->runChange('status', $id, ['is_active' => $this->request->getPost('is_active') === '1']);
    }

    public function permissions(int $id)
    {
        if (!$this->validateData($this->request->getPost(), ['can_manage_users' => 'required|in_list[0,1]', 'can_manage_wbs' => 'required|in_list[0,1]', 'can_manage_complaints' => 'permit_empty|in_list[0,1]', 'can_manage_website' => 'permit_empty|in_list[0,1]'])) return redirect()->to(base_url('admin/users/' . $id))->with('error', 'Hak akses tidak valid.');
        return $this->runChange('permissions', $id, $this->request->getPost(['can_manage_users', 'can_manage_wbs', 'can_manage_complaints', 'can_manage_website']));
    }

    public function resetPassword(int $id)
    {
        if (!$this->validateData($this->request->getPost(), ['password' => 'required|min_length[12]|max_length[72]', 'password_confirm' => 'required|matches[password]'])) return redirect()->to(base_url('admin/users/' . $id))->with('error', 'Password minimal 12 karakter dan konfirmasi harus sama.');
        return $this->runChange('reset_password', $id, ['password' => $this->request->getPost('password')]);
    }
    public function delete(int $id)
    {
        if (!session('can_manage_users') || strtolower((string) session('user')) !== 'superadmin') {
            return $this->response->setStatusCode(403)->setBody('Hanya superadmin yang dapat menghapus user.');
        }
        if (!$this->validateData($this->request->getPost(), ['confirm_username' => 'required|max_length[100]'])) {
            return redirect()->to(base_url('admin/users/' . $id))->with('error', 'Ketik username untuk mengonfirmasi penghapusan.');
        }
        return $this->runChange('delete', $id, ['confirm_username' => (string) $this->request->getPost('confirm_username')]);
    }

}

<?php

namespace App\Controllers;

use App\Libraries\ActivityAuditLog;

class AdminAuditLogController extends BaseController
{
    public function index()
    {
        $username = mb_substr(trim((string) $this->request->getGet('username')), 0, 100);
        $action = (string) $this->request->getGet('action');
        $actions = ['view' => 'Buka halaman', 'submit' => 'Kirim / simpan data', 'update' => 'Perbarui data', 'delete' => 'Hapus data', 'login' => 'Login berhasil', 'logout' => 'Logout'];
        if (!isset($actions[$action])) $action = '';
        $builder = ActivityAuditLog::visible(db_connect()->table('activity_audit_log'));
        if ($username !== '') $builder->like('actor_name', $username);
        if ($action !== '') $builder->where('action', $action);
        $total = $builder->countAllResults(false);
        $page = min(max(1, (int) $this->request->getGet('page')), max(1, (int) ceil($total / 30)));
        $logs = $builder->orderBy('id', 'DESC')->limit(30, ($page - 1) * 30)->get()->getResultArray();
        return $this->render_dashboard('dashboard/users/audit', compact('username', 'action', 'actions', 'total', 'page', 'logs') + ['title' => 'Audit Log', 'canSeeOwn' => ActivityAuditLog::canSeeOwn()]);
    }
}

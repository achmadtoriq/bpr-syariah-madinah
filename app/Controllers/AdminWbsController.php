<?php

namespace App\Controllers;

use App\Models\WbsReportModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminWbsController extends BaseController
{
    private function find(int $id): array
    {
        $report = (new WbsReportModel())->find($id);
        if (!$report) throw PageNotFoundException::forPageNotFound();
        return $report;
    }

    private function audit(int $id, string $action): void
    {
        db_connect()->table('wbs_audits')->insert(['report_id' => $id, 'actor' => session('wbs_actor'), 'action' => $action, 'created_at' => date('Y-m-d H:i:s')]);
    }

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        if (!in_array($status, WbsReportModel::STATUSES, true)) $status = '';
        $model = new WbsReportModel();
        $model->select('id,ticket,category,subject,identity_mode,status,created_at');
        if ($status !== '') $model->where('status', $status);
        return $this->render_dashboard('dashboard/wbs/index', ['title' => 'Pengelolaan WBS', 'reports' => $model->orderBy('id', 'DESC')->paginate(20), 'pager' => $model->pager, 'status' => $status, 'statuses' => WbsReportModel::STATUSES]);
    }

    public function detail(int $id)
    {
        helper('form');
        $report = $this->find($id);
        $this->audit($id, 'view');
        $updates = db_connect()->table('wbs_updates')->where('report_id', $id)->orderBy('id', 'DESC')->get()->getResultArray();
        $auditQuery = db_connect()->table('wbs_audits')->where('report_id', $id);
        if (session('can_manage_users') && !\App\Libraries\ActivityAuditLog::canSeeOwn()) $auditQuery->where('LOWER(actor) !=', strtolower((string) session('user')))->where('LOWER(actor) !=', 'superadmin');
        $audits = $auditQuery->orderBy('id', 'DESC')->limit(30)->get()->getResultArray();
        return $this->render_dashboard('dashboard/wbs/detail', ['title' => $report['ticket'], 'report' => $report, 'updates' => $updates, 'audits' => $audits, 'statuses' => WbsReportModel::STATUSES]);
    }

    public function update(int $id)
    {
        $report = $this->find($id);
        if (!$this->validateData($this->request->getPost(), ['status' => 'required|in_list[' . implode(',', WbsReportModel::STATUSES) . ']', 'visibility' => 'required|in_list[public,internal]', 'message' => 'required|max_length[5000]'])) {
            return redirect()->to(base_url('admin/wbs/' . $id))->with('error', 'Status, jenis tanggapan, dan catatan wajib diisi dengan benar.');
        }
        $internal = $this->request->getPost('visibility') === 'internal';
        $status = $internal ? $report['status'] : $this->request->getPost('status');
        $db = db_connect();
        try {
            $db->transStart();
            $db->table('wbs_updates')->insert(['report_id' => $id, 'status' => $status, 'message' => trim((string) $this->request->getPost('message')), 'is_internal' => $internal, 'actor' => session('wbs_actor'), 'created_at' => date('Y-m-d H:i:s')]);
            (new WbsReportModel())->update($id, ['status' => $status]);
            $this->audit($id, $internal ? 'internal_note' : 'public_update');
            $db->transComplete();
            if (!$db->transStatus()) throw new \RuntimeException('WBS update failed');
        } catch (\Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Pembaruan WBS gagal ({type}).', ['type' => get_class($exception)]);
            return redirect()->to(base_url('admin/wbs/' . $id))->with('error', 'Pembaruan belum tersimpan. Silakan coba lagi.');
        }
        return redirect()->to(base_url('admin/wbs/' . $id))->with('success', 'Pembaruan WBS tersimpan.');
    }

    public function attachment(int $id)
    {
        $report = $this->find($id);
        $path = WRITEPATH . 'uploads/wbs/' . basename($report['attachment'] ?? '');
        if (!$report['attachment'] || !is_file($path)) throw PageNotFoundException::forPageNotFound();
        $this->audit($id, 'download');
        return $this->response->setHeader('X-Content-Type-Options', 'nosniff')->download($path, null)->setFileName($report['attachment_name']);
    }
}

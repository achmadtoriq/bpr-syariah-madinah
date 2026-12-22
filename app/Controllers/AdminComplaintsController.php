<?php

namespace App\Controllers;

use App\Libraries\ComplaintNotifications;
use App\Models\ComplaintModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminComplaintsController extends BaseController
{
    public function index()
    {
        $model = new ComplaintModel();
        $status = (string) $this->request->getGet('status');
        $source = (string) $this->request->getGet('source');
        if (in_array($source, ['website', 'email'], true)) $model->where('source', $source);
        if (in_array($status, ComplaintModel::STATUSES, true)) {
            $model->where('status', $status);
        }
        $complaints = $model->orderBy('id', 'DESC')->paginate(15);
        return $this->render_dashboard('dashboard/complaints/index', [
            'title' => 'Pengaduan Nasabah', 'complaints' => $complaints,
            'pager' => $model->pager, 'statuses' => ComplaintModel::STATUSES, 'status' => $status, 'source' => $source,
            'mailboxState' => db_connect()->table('complaint_mailboxes')->orderBy('id', 'DESC')->get()->getRowArray(),
            'pendingReceipts' => db_connect()->table('complaint_receipts')->whereIn('status', ['pending','sending'])->countAllResults(),
        ]);
    }

    public function detail(int $id)
    {
        helper('form');
        $complaint = $this->find($id);
        $updates = db_connect()->table('complaint_updates')->where('complaint_id', $id)->orderBy('id', 'DESC')->get()->getResultArray();
        return $this->render_dashboard('dashboard/complaints/detail', [
            'title' => $complaint['ticket'], 'complaint' => $complaint, 'updates' => $updates, 'statuses' => ComplaintModel::STATUSES,
            'emailAttachments' => db_connect()->table('complaint_email_attachments')->where('complaint_id', $id)->get()->getResultArray(),
        ]);
    }

    public function emailAttachment(int $complaintId, int $attachmentId)
    {
        $this->find($complaintId);
        $file = db_connect()->table('complaint_email_attachments')->where('id', $attachmentId)->where('complaint_id', $complaintId)->get()->getRowArray();
        if (!$file || basename($file['stored_name']) !== $file['stored_name'] || !is_file(WRITEPATH . 'uploads/complaints/' . $file['stored_name'])) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->download(WRITEPATH . 'uploads/complaints/' . $file['stored_name'], null)->setFileName($file['filename']);
    }

    public function update(int $id)
    {
        $complaint = $this->find($id);
        $rules = [
            'status' => 'required|in_list[' . implode(',', ComplaintModel::STATUSES) . ']',
            'message' => 'required|max_length[5000]',
            'visibility' => 'required|in_list[public,internal]',
        ];
        if (!$this->validateData($this->request->getPost(), $rules)) {
            return redirect()->back()->withInput()->with('error', 'Status, jenis catatan, dan tanggapan wajib diisi dengan benar.');
        }
        $internal = $this->request->getPost('visibility') === 'internal';
        $status = $internal ? $complaint['status'] : $this->request->getPost('status');
        $message = trim((string) $this->request->getPost('message'));
        $db = db_connect();
        $db->transStart();
        $db->table('complaint_updates')->insert([
            'complaint_id' => $id, 'status' => $status, 'message' => $message,
            'is_internal' => $internal ? 1 : 0, 'created_at' => date('Y-m-d H:i:s'),
        ]);
        (new ComplaintModel())->update($id, ['status' => $status]);
        $db->transComplete();
        if (!$db->transStatus()) {
            return redirect()->back()->with('error', 'Pembaruan belum tersimpan. Silakan coba lagi.');
        }
        $sent = true;
        if (!$internal) {
            $complaint['status'] = $status;
            $sent = (new ComplaintNotifications())->send($complaint, $message);
            (new ComplaintModel())->update($id, ['email_sent' => $sent]);
        }
        return redirect()->to(base_url('admin/pengaduan/' . $id))
            ->with('success', $internal ? 'Catatan internal tersimpan. Tidak ada email yang dikirim ke pelapor.' : ($sent ? 'Pembaruan tersimpan dan notifikasi email telah dikirim ke pelapor.' : 'Pembaruan tersimpan, tetapi email belum terkirim. Pelapor tetap dapat melihatnya melalui tautan pribadi.'));
    }

    public function attachment(int $id)
    {
        $complaint = $this->find($id);
        $path = WRITEPATH . 'uploads/complaints/' . basename($complaint['attachment'] ?? '');
        if (!$complaint['attachment'] || !is_file($path)) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $this->response->download($path, null)->setFileName($complaint['attachment_name']);
    }

    public function renewLink(int $id)
    {
        $complaint = $this->find($id);
        $token = bin2hex(random_bytes(32));
        $model = new ComplaintModel();
        $model->update($id, ['token_hash' => hash('sha256', $token)]);
        $url = base_url('pengaduan/lacak/' . $token);
        $sent = (new ComplaintNotifications())->send($complaint, 'Tautan pelacakan pribadi telah diperbarui. Tautan sebelumnya tidak berlaku lagi.', $url);
        $model->update($id, ['email_sent' => $sent]);
        return redirect()->to(base_url('admin/pengaduan/' . $id))
            ->with('success', $sent ? 'Tautan lama dicabut dan tautan baru dikirim ke email pelapor.' : 'Tautan lama dicabut. Email belum terkirim; sampaikan tautan pengganti hanya kepada pelapor yang telah diverifikasi.')
            ->with('tracking_url', $url);
    }

    private function find(int $id): array
    {
        $complaint = (new ComplaintModel())->find($id);
        if (!$complaint) {
            throw PageNotFoundException::forPageNotFound();
        }
        return $complaint;
    }
}

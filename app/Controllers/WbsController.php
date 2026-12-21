<?php

namespace App\Controllers;

use App\Models\WbsReportModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class WbsController extends BaseController
{
    private function privateHeaders(): void
    {
        $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('Referrer-Policy', 'no-referrer')->setHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function index()
    {
        helper(['form', 'wbs']);
        $this->privateHeaders();
        return $this->render('main/wbs/index', ['privatePage' => true, 'accepting' => wbs_accepting_reports(), 'categories' => WbsReportModel::CATEGORIES]);
    }

    public function csrf()
    {
        helper('form');
        $this->privateHeaders();
        return $this->response->setJSON(['name' => csrf_token(), 'hash' => csrf_hash()]);
    }

    private function reject(string $message)
    {
        return redirect()->to(base_url('whistleblowing-system') . '#form-wbs')->withCookies()->with('wbs_error', $message);
    }

    public function store()
    {
        helper(['form', 'wbs']);
        $this->privateHeaders();
        if (!wbs_accepting_reports()) return $this->reject('Penerimaan laporan WBS belum tersedia. Silakan kembali lagi.');
        if (!service('throttler')->check('wbs-submit-' . hash('sha256', $this->request->getIPAddress()), 3, 3600)) {
            return $this->reject('Batas pengiriman tercapai. Silakan coba kembali satu jam lagi.');
        }
        $anonymous = $this->request->getPost('identity_mode') === 'anonymous';
        $rules = [
            'identity_mode' => 'required|in_list[anonymous,confidential]',
            'category' => 'required|in_list[' . implode(',', WbsReportModel::CATEGORIES) . ']',
            'subject' => 'required|max_length[160]',
            'reported_person' => 'required|max_length[255]',
            'incident_date' => 'permit_empty|valid_date[Y-m-d]',
            'incident_location' => 'required|max_length[255]',
            'message' => 'required|min_length[30]|max_length[5000]',
            'consent' => 'required|in_list[1]',
            'website' => 'permit_empty|max_length[0]',
        ];
        if (!$anonymous) {
            $rules += ['reporter_name' => 'required|max_length[120]', 'reporter_email' => 'permit_empty|valid_email|max_length[254]', 'reporter_phone' => 'permit_empty|regex_match[/^[0-9+() .-]{8,25}$/]'];
        }
        $file = $this->request->getFile('attachment');
        $hasFile = $file && $file->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasFile) $rules['attachment'] = 'uploaded[attachment]|max_size[attachment,5120]';
        if (!$this->validateData($this->request->getPost(), $rules)) {
            return $this->reject('Periksa kolom wajib, email, tanggal, dan ukuran berkas. Kronologi minimal 30 karakter. Isi kembali data dan pilih ulang berkas; isi laporan tidak disalin ke sesi browser.');
        }
        $extension = null;
        if ($hasFile) {
            $extension = strtolower($file->getClientExtension());
            $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
            if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) return $this->reject('Lampiran harus berupa PDF, JPG, atau PNG yang valid.');
            if ($mime !== 'application/pdf') {
                $dimensions = @getimagesize($file->getTempName());
                if (!$dimensions || $dimensions[0] * $dimensions[1] > 24000000 || $file->getSize() > 1024 * 1024) {
                    return $this->reject('Gambar maksimal 1 MB setelah kompresi dan maksimal 24 megapiksel. Pilih ulang gambar lalu tunggu preview muncul.');
                }
            }
        }
        $path = null;
        $db = null;
        try {
            $token = bin2hex(random_bytes(32));
            $data = ['ticket' => 'WBS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5))), 'token_hash' => hash('sha256', $token), 'identity_mode' => $anonymous ? 'anonymous' : 'confidential', 'status' => 'Diterima'];
            foreach (['category', 'subject', 'reported_person', 'incident_location', 'message'] as $field) $data[$field] = trim((string) $this->request->getPost($field));
            $data['incident_date'] = $this->request->getPost('incident_date') ?: null;
            foreach (['reporter_name', 'reporter_email', 'reporter_phone'] as $field) {
                $data[$field] = $anonymous ? null : (trim((string) $this->request->getPost($field)) ?: null);
            }
            if ($hasFile) {
                $data['attachment'] = bin2hex(random_bytes(16)) . '.' . $extension;
                $data['attachment_name'] = basename(str_replace('\\', '/', $file->getClientName()));
                $file->move(WRITEPATH . 'uploads/wbs', $data['attachment']);
                $path = WRITEPATH . 'uploads/wbs/' . $data['attachment'];
            }
            $db = db_connect();
            $db->transStart();
            $id = (new WbsReportModel())->insert($data, true);
            if (!$id) throw new \RuntimeException('WBS insert failed');
            $db->table('wbs_updates')->insert(['report_id' => $id, 'status' => 'Diterima', 'message' => 'Laporan telah diterima dan menunggu pemeriksaan pengelola WBS.', 'is_internal' => false, 'actor' => 'system', 'created_at' => date('Y-m-d H:i:s')]);
            $db->transComplete();
            if (!$db->transStatus()) throw new \RuntimeException('WBS transaction failed');
        } catch (\Throwable $exception) {
            if ($db) $db->transRollback();
            if ($path && is_file($path)) unlink($path);
            log_message('error', 'Penyimpanan WBS gagal ({type}).', ['type' => get_class($exception)]);
            return $this->reject('Laporan belum tersimpan. Silakan coba lagi.');
        }
        // The raw tracking secret is never stored in the database, session, or email queue.
        return redirect()->to(base_url('whistleblowing-system/lacak/' . $token))->withCookies()->with('wbs_created', true);
    }

    public function track(string $token)
    {
        $this->privateHeaders();
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) throw PageNotFoundException::forPageNotFound();
        $report = (new WbsReportModel())->select('id,ticket,status,created_at')->where('token_hash', hash('sha256', $token))->first();
        if (!$report) throw PageNotFoundException::forPageNotFound();
        $updates = db_connect()->table('wbs_updates')->select('status,message,created_at')->where('report_id', $report['id'])->where('is_internal', false)->orderBy('id', 'DESC')->get()->getResultArray();
        return view('main/wbs/tracking', compact('report', 'updates'));
    }
}

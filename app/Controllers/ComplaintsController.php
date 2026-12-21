<?php

namespace App\Controllers;

use App\Libraries\ComplaintNotifications;
use App\Models\ComplaintModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class ComplaintsController extends BaseController
{
    public function index()
    {
        helper('form');
        $this->response->setHeader('Cache-Control', 'private, no-store');
        return $this->render('main/complaints', ['categories' => ComplaintModel::CATEGORIES]);
    }

    public function csrf()
    {
        helper('form');
        return $this->response->setHeader('Cache-Control', 'private, no-store')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow')
            ->setJSON(['name' => csrf_token(), 'hash' => csrf_hash()]);
    }

    public function store()
    {
        helper('form');
        $file = $this->request->getFile('attachment');
        $rules = [
            'name' => 'required|max_length[120]',
            'mother_name' => 'permit_empty|max_length[120]',
            'email' => 'required|valid_email|max_length[254]',
            'phone' => 'required|regex_match[/^[0-9+() .-]{8,25}$/]',
            'category' => 'required|in_list[' . implode(',', ComplaintModel::CATEGORIES) . ']',
            'subject' => 'required|max_length[160]',
            'message' => 'required|min_length[30]|max_length[5000]',
            'consent' => 'required|in_list[1]',
            'website' => 'permit_empty|max_length[0]',
        ];
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            $rules['attachment'] = 'uploaded[attachment]|max_size[attachment,5120]';
        }
        if (!$this->validateData($this->request->getPost(), $rules)) {
            return redirect()->to(base_url('pengaduan') . '#form-pengaduan')->withCookies()->withInput()
                ->with('complaint_errors', $this->validator->getErrors());
        }
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            // Inspect the actual content without trusting the browser MIME type.
            $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
            $allowed = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
            $extension = strtolower($file->getClientExtension());
            if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) {
                return redirect()->to(base_url('pengaduan') . '#form-pengaduan')->withCookies()->withInput()
                    ->with('complaint_error', 'Bukti pendukung harus berupa berkas PDF, JPG, atau PNG yang valid.');
            }
            if ($mime !== 'application/pdf') {
                if ($file->getSize() > 1024 * 1024) {
                    return redirect()->to(base_url('pengaduan') . '#form-pengaduan')->withCookies()->withInput()
                        ->with('complaint_error', 'Gambar yang dikirim maksimal 1 MB. Pilih ulang gambar dan tunggu kompresi selesai sebelum mengirim.');
                }
                $dimensions = @getimagesize($file->getTempName());
                if (!$dimensions || $dimensions[0] * $dimensions[1] > 24000000) {
                    return redirect()->to(base_url('pengaduan') . '#form-pengaduan')->withCookies()->withInput()
                        ->with('complaint_error', 'Gambar harus valid dan memiliki resolusi maksimal 24 megapiksel.');
                }
            }
        }
        if (!service('throttler')->check('complaint-' . hash('sha256', $this->request->getIPAddress()), 3, 3600)) {
            return redirect()->to(base_url('pengaduan') . '#form-pengaduan')->withCookies()->withInput()
                ->with('complaint_error', 'Batas pengiriman tercapai. Silakan coba kembali satu jam lagi atau hubungi kantor kami.');
        }
        $savedPath = null;
        $saveStage = 'database';
        try {
            $model = new ComplaintModel();
            $db = db_connect();
            $db->initialize();
            $token = bin2hex(random_bytes(32));
            $data = [];
            foreach (['name', 'email', 'phone', 'category', 'subject', 'message'] as $field) {
                $data[$field] = trim((string) $this->request->getPost($field));
            }
            $data['mother_name'] = trim((string) $this->request->getPost('mother_name')) ?: null;
            $data['ticket'] = 'MDN-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(5)));
            $data['token_hash'] = hash('sha256', $token);
            $data['status'] = 'Diterima';
            $file = $this->request->getFile('attachment');
            if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
                $saveStage = 'attachment';
                $data['attachment'] = bin2hex(random_bytes(16)) . '.' . $extension;
                $data['attachment_name'] = $file->getClientName();
                $file->move(WRITEPATH . 'uploads/complaints', $data['attachment']);
                $savedPath = WRITEPATH . 'uploads/complaints/' . $data['attachment'];
            }
            $saveStage = 'complaint';
            $db->transStart();
            $id = $model->insert($data, true);
            if (!$id) {
                throw new \RuntimeException('Ticket insert failed');
            }
            $saveStage = 'history';
            $db->table('complaint_updates')->insert([
                'complaint_id' => $id, 'status' => 'Diterima', 'is_internal' => 0,
                'message' => 'Pengaduan Anda telah tercatat dan menunggu pemeriksaan petugas.', 'created_at' => date('Y-m-d H:i:s'),
            ]);
            $saveStage = 'receipt_queue';
            (new \App\Libraries\ComplaintReceiptQueue())->enqueue((int) $id, $token);
            $saveStage = 'commit';
            $db->transComplete();
            if (!$db->transStatus()) {
                throw new \RuntimeException('Ticket transaction failed');
            }
        } catch (\Throwable $exception) {
            if (isset($db)) {
                $db->transRollback();
            }
            if ($savedPath && is_file($savedPath)) {
                unlink($savedPath);
            }
            log_message('error', 'Penyimpanan pengaduan gagal: tahap={stage}; jenis={type}; kode={code}.', [
                'stage' => $saveStage, 'type' => get_class($exception), 'code' => (string) $exception->getCode(),
            ]);
            return redirect()->to(base_url('pengaduan') . '#form-pengaduan')->withCookies()->withInput()
                ->with('complaint_error', 'Pengaduan belum tersimpan karena layanan sedang tidak tersedia. Silakan coba lagi atau hubungi (0322) 314 999.');
        }
        $trackingUrl = base_url('pengaduan/lacak/' . $token);
        $sent = (new \App\Libraries\ComplaintReceiptQueue())->deliverFor((int) $id);
        $model->update($id, ['email_sent' => $sent]);
        return redirect()->to($trackingUrl)->withCookies()->with('complaint_created', true);
    }

    public function resendLink()
    {
        helper('form');
        $input = [
            'recovery_ticket' => strtoupper(trim((string) $this->request->getPost('recovery_ticket'))),
            'recovery_email' => trim((string) $this->request->getPost('recovery_email')),
            'recovery_website' => (string) $this->request->getPost('recovery_website'),
        ];
        $redirect = redirect()->to(base_url('pengaduan') . '#pantau-pengaduan')->withCookies();
        if (!$this->validateData($input, [
            'recovery_ticket' => 'required|regex_match[/^[A-Z0-9-]{6,40}$/]',
            'recovery_email' => 'required|valid_email|max_length[254]',
        ])) {
            return $redirect->with('complaint_recovery_error', 'Periksa kembali nomor tiket dan alamat email Anda.')
                ->with('complaint_recovery_input', array_intersect_key($input, array_flip(['recovery_ticket', 'recovery_email'])));
        }

        // Keep the reply identical for an unknown ticket, wrong email, throttled request or SMTP failure.
        $redirect->with('complaint_recovery_notice', 'Jika nomor tiket dan email sesuai, tautan pelacakan pengganti akan dikirim ke email terdaftar. Periksa kotak masuk dan spam. Jika belum diterima, tunggu sebelum mencoba lagi atau hubungi petugas.');
        $identity = hash('sha256', $input['recovery_ticket'] . '|' . strtolower($input['recovery_email']));
        if ($input['recovery_website'] !== ''
            || !service('throttler')->check('complaint-recovery-ip-' . hash('sha256', $this->request->getIPAddress()), 5, 3600)
            || !service('throttler')->check('complaint-recovery-ticket-' . $identity, 3, 3600)) {
            return $redirect;
        }
        $model = new ComplaintModel();
        $complaint = $model->where('ticket', $input['recovery_ticket'])
            ->where('LOWER(email)', strtolower($input['recovery_email']))->first();
        if (!$complaint) {
            return $redirect;
        }

        $token = bin2hex(random_bytes(32));
        $db = db_connect();
        $db->transBegin();
        try {
            // The conditional write serializes concurrent recovery requests for this ticket.
            $updated = $db->table('complaints')->where('id', $complaint['id'])
                ->where('token_hash', $complaint['token_hash'])->update([
                    'token_hash' => hash('sha256', $token), 'email_sent' => true, 'updated_at' => date('Y-m-d H:i:s'),
                ]);
            if (!$updated || $db->affectedRows() !== 1 || !$db->transStatus()) {
                $db->transRollback();
                return $redirect;
            }
            $sent = (new ComplaintNotifications())->send($complaint,
                'Berikut tautan pelacakan pengganti yang Anda minta. Setelah penggantian berhasil, gunakan tautan ini untuk melihat perkembangan pengaduan; tautan sebelumnya tidak berlaku.',
                base_url('pengaduan/lacak/' . $token));
            if (!$sent) {
                // Keep the old link valid when the replacement email cannot be sent.
                $db->transRollback();
                return $redirect;
            }
            if (!$db->transCommit()) {
                throw new \RuntimeException('Recovery transaction could not be committed');
            }
        } catch (\Throwable $exception) {
            $db->transRollback();
            log_message('error', 'Pemulihan tautan pengaduan gagal untuk tiket {ticket}.', ['ticket' => $complaint['ticket']]);
        }
        return $redirect;
    }

    public function track(string $token)
    {
        if (!preg_match('/^[a-f0-9]{64}$/D', $token)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $complaint = (new ComplaintModel())->where('token_hash', hash('sha256', $token))->first();
        if (!$complaint) {
            throw PageNotFoundException::forPageNotFound();
        }
        $updates = db_connect()->table('complaint_updates')->where('complaint_id', $complaint['id'])
            ->where('is_internal', 0)->orderBy('id', 'DESC')->get()->getResultArray();
        $seo = \App\Libraries\SeoMetadata::build('pengaduan', [], true);
        $this->response->setHeader('Cache-Control', 'private, no-store')->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        return view('main/complaint_tracking', compact('complaint', 'updates', 'seo'));
    }
}

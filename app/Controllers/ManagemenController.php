<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ManagemenModel;
use CodeIgniter\HTTP\ResponseInterface;

class ManagemenController extends BaseController
{
    public function index()
    {
        $title = 'Management Dashboard';
        $model = new ManagemenModel();
        $managements = $model->findAll();
        $flag = true;
        return $this->render_dashboard('dashboard/managemen/main', compact('title', 'managements', 'flag'));
    }

    public function create() {
        $title = 'Create Data Management';
        $flag = false;
        return $this->render_dashboard('dashboard/managemen/main', compact('title', 'flag'));
    }

    public function store()
    {
        // Validasi CSRF otomatis jalan jika CSRF protection aktif di Config\Security
        if (! $this->request->is('post')) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Invalid request method',
                'csrf' => csrf_hash(),
            ]);
        }

        try {
            $data = array(
                'role'            => $this->request->getPost('role'),
                'jabatan'         => $this->request->getPost('jabatan'),
                'nama'            => $this->request->getPost('nama'),
                'kewarganegaraan' => $this->request->getPost('kewarganegaraan'),
                'tempat_lahir'    => $this->request->getPost('tempat_lahir'),
                'tanggal_lahir'   => $this->request->getPost('tanggal_lahir'),
                'pendidikan'      => implode(";", $this->request->getPost('pendidikan')),
                'pengalaman_kerja'=> implode(";", $this->request->getPost('pengalaman_kerja')),
                'pelatihan'       => implode(";", $this->request->getPost('pelatihan')),
            );

            $photo = $this->uploadPhoto((string) $data['nama']);
            if ($photo !== null) $data['photo'] = $photo;

            // --- Simpan ke DB ---
            $model = new ManagemenModel();
            if (!$model->insert($data)) throw new \RuntimeException('Data belum tersimpan.');

            return $this->response->setJSON([
                'status' => 'success',
                'message' => 'Data berhasil disimpan',
                'csrf' => csrf_hash(),
            ]);

        } catch (\Throwable $e) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Terjadi kesalahan: ' . $e->getMessage(),
                'csrf' => csrf_hash(),
            ]);
        }
    }

    public function editPhoto(int $id)
    {
        helper('form');
        $management = (new ManagemenModel())->find($id);
        if (!$management) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return $this->render_dashboard('dashboard/managemen/photo', [
            'title' => 'Edit Foto Manajemen', 'management' => $management,
            'photoUrl' => \App\Libraries\ManagementPhoto::url($management['photo'] ?? null),
        ]);
    }

    public function updatePhoto(int $id)
    {
        $model = new ManagemenModel();
        $management = $model->find($id);
        if (!$management) return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Data manajemen tidak ditemukan.', 'csrf' => csrf_hash()]);
        $photo = null;
        try {
            $photo = $this->uploadPhoto((string) $management['nama'], true);
            // Only the photo is editable here; preserve all biographical data.
            if (!$model->update($id, ['photo' => $photo])) throw new \RuntimeException('Foto belum tersimpan.');
            return $this->response->setJSON(['status' => 'success', 'message' => 'Foto berhasil diperbarui.', 'csrf' => csrf_hash()]);
        } catch (\Throwable $exception) {
            if ($photo !== null && is_file(FCPATH . $photo)) unlink(FCPATH . $photo);
            log_message('error', 'Pembaruan foto manajemen gagal ({type}).', ['type' => get_class($exception)]);
            return $this->response->setJSON(['status' => 'error', 'message' => $exception instanceof \DomainException ? $exception->getMessage() : 'Foto belum tersimpan. Silakan coba kembali.', 'csrf' => csrf_hash()]);
        }
    }

    private function uploadPhoto(string $name, bool $required = false): ?string
    {
        $file = $this->request->getFile('image');
        if (!$file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            if ($required) throw new \DomainException('Pilih foto baru terlebih dahulu.');
            return null;
        }
        $message = 'Foto tidak valid. Gunakan JPG, PNG, atau WEBP maksimal 1 MB setelah kompresi dan dimensi maksimal 1600 × 1600 piksel.';
        if (!$file->isValid()) throw new \DomainException($message);
        $temporary = $file->getTempName();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($temporary);
        $dimensions = @getimagesize($temporary);
        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mime]) || !$dimensions || ($dimensions['mime'] ?? '') !== $mime
            || filesize($temporary) > 1024 * 1024 || $dimensions[0] < 1 || $dimensions[1] < 1
            || $dimensions[0] > 1600 || $dimensions[1] > 1600) throw new \DomainException($message);
        $uploadPath = FCPATH . 'assets/uploads/managemen';
        if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true) && !is_dir($uploadPath)) throw new \RuntimeException('Folder foto tidak tersedia.');
        $safeName = trim(preg_replace('/[^a-z0-9_-]+/', '_', strtolower($name)), '_') ?: 'profil';
        $extension = $extensions[$mime];
        $file->move($uploadPath, $safeName . '.' . $extension);
        return 'assets/uploads/managemen/' . $file->getName();
    }

    public function delete($id)
    {
        $model = new ManagemenModel();
        $managemen = $model->find($id);

        if (!$managemen) {
            return $this->response->setJSON([
                'status' => 'error',
                'message' => 'Data tidak ditemukan.'
            ]);
        }

        // Hapus file dari folder public/laporan
        $filePath = ROOTPATH . 'public/uploads/managemen/' . $managemen['photo'];
        if (file_exists($filePath)) {
            unlink($filePath);
        }

        // Hapus dari database
        $model->delete($id);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Data berhasil dihapus.'
        ]);
    }
}

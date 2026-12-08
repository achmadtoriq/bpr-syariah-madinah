<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\ImageModel;
use CodeIgniter\Config\Services;
use CodeIgniter\HTTP\ResponseInterface;

class UploadController extends BaseController
{
    protected $imageModel;
    public function __construct()
    {

        $this->imageModel = new ImageModel();
    }

    public function index()
    {
        $data = array();
        $data['title'] = 'Upload Page';
        $data['images'] = $this->imageModel->findAll();

        return $this->render_dashboard('dashboard/upload', $data);
    }

    public function proses()
    {
        $file = $this->request->getFile('image');
        $desc = $this->request->getPost('description');
        $category = $this->request->getPost('category');

        if (!$file || !$file->isValid()) {
            return Services::response()
                ->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON(['message' => 'File tidak ditemukan atau tidak valid.']);
        }

        if (!in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'])) {
            return Services::response()
                ->setStatusCode(ResponseInterface::HTTP_BAD_REQUEST)
                ->setJSON(['message' => 'Hanya gambar (jpg, png, webp) yang diperbolehkan.']);
        }

        $newName = 'bprsmadinah_' . time() . '.jpg';
        $file->move(ROOTPATH . 'public/assets/uploads', $newName);

        $url_image = 'assets/uploads/' . $newName;

        /* insert data image */
        $this->imageModel->insert([
            'description'   => $desc,
            'image_url'     => $url_image,
            'loc_id'        => $category
        ]);

        return $this->response->setJSON([
            'status' => 'success',
            'message' => 'Berhasil diupload: ' . base_url($url_image)
        ]);
    }

    public function update($id)
    {
        if (!$this->imageModel->find($id)) {
            return $this->response->setStatusCode(404)
                ->setJSON(['message' => 'Gambar tidak ditemukan.']);
        }

        $description = $this->request->getPost('description');
        if (!is_string($description) || trim($description) === '' || mb_strlen(trim($description)) > 255) {
            return $this->response->setStatusCode(422)
                ->setJSON(['message' => 'Deskripsi wajib diisi, maksimal 255 karakter.']);
        }

        $description = trim($description);
        if (!$this->imageModel->update($id, ['description' => $description])) {
            return $this->response->setStatusCode(500)
                ->setJSON(['message' => 'Deskripsi gagal disimpan. Silakan coba lagi.']);
        }

        return $this->response->setJSON([
            'description' => $description,
            'message' => 'Deskripsi berhasil diperbarui.',
        ]);
    }

    function delete($id)
    {
        $image = $this->imageModel->find($id);
        if (!$image) {
            return $this->response->setJSON(['success' => false, 'message' => 'Gambar tidak ditemukan']);
        }

        $file = FCPATH . 'uploads/' . basename($image['image_url']);
        if (is_file($file)) {
            unlink($file);
        }

        $this->imageModel->delete($id);
        return $this->response->setJSON(['success' => true]);
    }
}

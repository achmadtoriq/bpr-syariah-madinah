<?php

namespace App\Controllers;

class ErrorsController extends BaseController
{
    public function notFound()
    {
        $this->response->setStatusCode(404);
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['message' => 'Halaman tidak ditemukan']);
        }

        return $this->response->setContentType('text/html')
            ->setBody(view('errors/html/custom_404'));
    }
}

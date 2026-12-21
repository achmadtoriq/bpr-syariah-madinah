<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use CodeIgniter\HTTP\ResponseInterface;

class KarirController extends BaseController
{
    public function index()
    {
        $title = "Karir | BPRS Madinah Lamongan";
        $vacancies = (new \App\Models\CareerVacancyModel())->visible()->orderBy('id', 'DESC')->findAll();
        return $this->render('/main/karir', compact('title', 'vacancies'));
    }
    public function detail(int $id)
    {
        $vacancy = (new \App\Models\CareerVacancyModel())->visible()->find($id);
        if (!$vacancy) throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        return $this->render('main/career_detail', ['title' => $vacancy['title'] . ' | Karir BPRS Madinah', 'vacancy' => $vacancy]);
    }

}

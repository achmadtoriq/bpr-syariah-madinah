<?php

namespace App\Controllers;

use App\Models\CareerVacancyModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class AdminCareersController extends BaseController
{
    public function index()
    {
        $query = mb_substr(trim((string) $this->request->getGet('q')), 0, 160);
        $status = (string) $this->request->getGet('status');
        if (!isset(CareerVacancyModel::STATUSES[$status])) $status = '';
        $model = new CareerVacancyModel();
        if ($query !== '') $model->like('title', $query);
        if ($status !== '') $model->where('status', $status);
        $vacancies = $model->orderBy('id', 'DESC')->paginate(20);
        return $this->render_dashboard('dashboard/careers/index', ['title' => 'Kelola Karir', 'vacancies' => $vacancies, 'pager' => $model->pager, 'query' => $query, 'status' => $status, 'statuses' => CareerVacancyModel::STATUSES]);
    }

    public function create()
    {
        return $this->form();
    }

    public function edit(int $id)
    {
        $vacancy = (new CareerVacancyModel())->find($id);
        if (!$vacancy) throw PageNotFoundException::forPageNotFound();
        return $this->form($vacancy);
    }

    private function form(array $vacancy = [])
    {
        helper('form');
        return $this->render_dashboard('dashboard/careers/form', ['title' => $vacancy ? 'Edit Lowongan' : 'Tambah Lowongan', 'vacancy' => $vacancy, 'statuses' => CareerVacancyModel::STATUSES, 'types' => CareerVacancyModel::TYPES]);
    }

    public function store()
    {
        return $this->save();
    }

    public function update(int $id)
    {
        if (!(new CareerVacancyModel())->find($id)) throw PageNotFoundException::forPageNotFound();
        return $this->save($id);
    }

    private function save(?int $id = null)
    {
        $fields = ['title', 'location', 'employment_type', 'description', 'requirements', 'application_instructions', 'application_email', 'deadline', 'status'];
        $input = [];
        foreach ($fields as $field) {
            $value = $this->request->getPost($field);
            $input[$field] = is_string($value) ? trim($value) : '';
        }
        $return = base_url('admin/karir/' . ($id ? $id . '/edit' : 'tambah'));
        if (!$this->validateData($input, [
            'title' => 'required|max_length[160]', 'location' => 'required|max_length[160]',
            'employment_type' => 'required|in_list[' . implode(',', CareerVacancyModel::TYPES) . ']',
            'description' => 'required|max_length[10000]', 'requirements' => 'required|max_length[10000]',
            'application_instructions' => 'required|max_length[5000]',
            'application_email' => 'permit_empty|valid_email|max_length[254]',
            'deadline' => 'permit_empty|valid_date[Y-m-d]',
            'status' => 'required|in_list[draft,published,closed]',
        ])) return redirect()->to($return)->withInput()->with('career_errors', $this->validator->getErrors());
        if ($input['status'] === 'published' && $input['deadline'] !== '' && $input['deadline'] < CareerVacancyModel::today()) {
            return redirect()->to($return)->withInput()->with('career_errors', ['deadline' => 'Batas lamaran sudah lewat. Perbarui tanggal atau simpan sebagai Draft/Ditutup.']);
        }
        $input['deadline'] = $input['deadline'] ?: null;
        $input['application_email'] = $input['application_email'] ?: null;
        try {
            $model = new CareerVacancyModel();
            $saved = $id ? $model->update($id, $input) : $model->insert($input);
            if (!$saved) throw new \RuntimeException('Career save failed');
            return redirect()->to(base_url('admin/karir'))->with('success', 'Lowongan berhasil disimpan.');
        } catch (\Throwable $exception) {
            log_message('error', 'Penyimpanan lowongan gagal ({type}).', ['type' => get_class($exception)]);
            return redirect()->to($return)->withInput()->with('error', 'Lowongan belum tersimpan. Silakan coba kembali.');
        }
    }
}

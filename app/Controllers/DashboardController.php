<?php

namespace App\Controllers;

use App\Controllers\BaseController;
use App\Models\DocumentModel;
use App\Models\ImageModel;
use App\Models\ManagemenModel;
use App\Models\NewsModel;
use App\Models\ComplaintModel;
use App\Models\InboxEmailModel;
use CodeIgniter\HTTP\ResponseInterface;

class DashboardController extends BaseController
{
    public function index()
    {
        $this->response->setHeader('Cache-Control', 'private, no-store');
        $title = 'Dashboard | Madinah';
        if (!session('can_manage_website')) return $this->reportsDashboard();
        $image = new ImageModel();
        $article = new NewsModel();
        $docs = new DocumentModel();
        $man = new ManagemenModel();
        $countImage = $image->select('loc_id, COUNT(*) as total')
        ->groupBy('loc_id')
        ->findAll();
        $countArtikel = $article->select('status, COUNT(*) as total')
        ->groupBy('status')
        ->findAll();
        $countDocs = $docs->select('type, COUNT(*) as total')
        ->groupBy('type')
        ->findAll();
        
        $countManagement = $man->select('COUNT(*) as total')
        ->findAll();

        $complaints = new ComplaintModel();
        $complaintCounts = session('can_manage_complaints') ? $complaints->select('status, COUNT(*) AS total')->groupBy('status')->findAll() : [];
        $recentComplaints = session('can_manage_complaints') ? $complaints->select('id, ticket, subject, category, status, created_at')->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->findAll(5) : [];
        $unreadEmails = (new InboxEmailModel())->where('is_read', 0)->countAllResults();

        return $this->render_dashboard('dashboard/home', compact('title', 'countImage', 'countArtikel', 'countDocs', 'countManagement', 'complaintCounts', 'recentComplaints', 'unreadEmails'), false, 'layouts/dashboard');
    }
    private function reportsDashboard()
    {
        $modules = [];
        foreach ([
            ['can_manage_complaints', ComplaintModel::class, 'Pengaduan Nasabah', 'admin/pengaduan'],
            ['can_manage_wbs', \App\Models\WbsReportModel::class, 'Whistleblowing System', 'admin/wbs'],
        ] as [$permission, $class, $label, $url]) {
            if (!session($permission)) continue;
            $model = new $class();
            $counts = array_column($model->select('status, COUNT(*) AS total')->groupBy('status')->findAll(), 'total', 'status');
            $modules[] = ['label' => $label, 'url' => $url, 'total' => array_sum($counts), 'new' => (int) ($counts['Diterima'] ?? 0), 'open' => array_sum($counts) - (int) ($counts['Selesai'] ?? 0) - (int) ($counts['Ditutup'] ?? 0), 'reports' => $model->select('id,ticket,subject,status,created_at')->orderBy('id', 'DESC')->findAll(5)];
        }
        return $this->render_dashboard('dashboard/report_home', ['title' => 'Dashboard Pengaduan', 'modules' => $modules]);
    }

}

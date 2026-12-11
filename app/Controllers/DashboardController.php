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
        $complaintCounts = $complaints->select('status, COUNT(*) AS total')->groupBy('status')->findAll();
        $recentComplaints = $complaints->select('id, ticket, subject, category, status, created_at')->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->findAll(5);
        $unreadEmails = (new InboxEmailModel())->where('is_read', 0)->countAllResults();

        return $this->render_dashboard('dashboard/home', compact('title', 'countImage', 'countArtikel', 'countDocs', 'countManagement', 'complaintCounts', 'recentComplaints', 'unreadEmails'), false, 'layouts/dashboard');
    }
}

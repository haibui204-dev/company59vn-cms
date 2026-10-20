<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Congtrinhxaydung;
use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\News;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_projects' => Congtrinhxaydung::count(),
            'total_news' => News::count(),
            'unread_contacts' => Contact::where('status', 0)->count(),
            'unread_applications' => Formtuyendung::where('status', 0)->count(),
        ];

        $recentContacts = Contact::orderBy('created_at', 'desc')->take(5)->get();
        $recentProjects = Congtrinhxaydung::with('descriptions')->orderBy('created_at', 'desc')->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentContacts', 'recentProjects'));
    }
}

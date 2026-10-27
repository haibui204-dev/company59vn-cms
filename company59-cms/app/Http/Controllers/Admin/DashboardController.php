<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Congtrinhxaydung;
use App\Models\Contact;
use App\Models\Formtuyendung;
use App\Models\News;
use App\Support\AdminPermissions;

class DashboardController extends Controller
{
    public function index()
    {
        $canViewPii = AdminPermissions::allows(auth()->user(), 'pii.view');

        $stats = [
            'total_projects' => Congtrinhxaydung::count(),
            'total_news' => News::count(),
            // Candidate/contact aggregates are PII-adjacent; do not even count
            // them for a role without pii.view.
            'unread_contacts' => $canViewPii ? Contact::where('status', 0)->count() : 0,
            'unread_applications' => $canViewPii ? Formtuyendung::where('status', 0)->count() : 0,
        ];

        // Never load contact rows for an editor: the dashboard used to render
        // names/emails/phones to every authenticated role.
        $recentContacts = $canViewPii
            ? Contact::orderBy('created_at', 'desc')->take(5)->get()
            : collect();

        $recentProjects = Congtrinhxaydung::with('descriptions')->orderBy('created_at', 'desc')->take(5)->get();

        return view('admin.dashboard', compact('stats', 'recentContacts', 'recentProjects'));
    }
}

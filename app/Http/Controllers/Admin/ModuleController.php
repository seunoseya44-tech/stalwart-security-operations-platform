<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\Guard;
use App\Models\GuardDeployment;
use App\Models\IncidentReport;
use App\Models\JobPost;
use App\Models\QuoteRequest;
use App\Models\Service;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use App\Models\Vehicle;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ModuleController extends Controller
{
    public function __invoke(string $module): View
    {
        abort_unless(Auth::user()?->canAccessModule($module), 403);

        $modules = [
            'services' => ['Services Management', Service::with('category')->latest()->paginate(15), ['title', 'category.name', 'is_featured', 'is_published']],
            'quotes' => ['Quote Requests', QuoteRequest::with('convertedClient')->latest()->paginate(15), ['full_name', 'company_name', 'service_needed', 'assigned_to', 'status']],
            'contacts' => ['Contact Messages', ContactMessage::latest()->paginate(15), ['name', 'subject', 'assigned_to', 'status', 'created_at']],
            'guards' => ['Guard Management', Guard::latest()->paginate(15), ['guard_id_number', 'full_name', 'rank', 'deployment_status', 'assigned_branch']],
            'deployments' => ['Guard Deployments', GuardDeployment::with('client')->latest()->paginate(15), ['client.name', 'site_location', 'guards_required', 'supervisor', 'status']],
            'clients' => ['Client Management', Client::latest()->paginate(15), ['name', 'type', 'contact_person', 'service_requested', 'billing_status']],
            'vehicles' => ['Vehicle Tracking Records', Vehicle::with('client')->latest()->paginate(15), ['plate_number', 'client.name', 'tracking_status', 'subscription_status', 'last_known_location']],
            'incidents' => ['Incident Reports', IncidentReport::latest()->paginate(15), ['title', 'type', 'location', 'status', 'created_at']],
            'blog' => ['Blog / Security Tips', BlogPost::latest()->paginate(15), ['title', 'author', 'status', 'published_at']],
            'testimonials' => ['Testimonials', Testimonial::latest()->paginate(15), ['client_name', 'client_company', 'rating', 'service_used', 'is_published']],
            'careers' => ['Careers / Recruitment', JobPost::latest()->paginate(15), ['title', 'type', 'location', 'deadline', 'is_published']],
            'settings' => ['Site Settings', SiteSetting::orderBy('group')->paginate(30), ['group', 'key', 'value', 'type']],
        ];

        abort_unless(isset($modules[$module]), 404);

        return view('admin.module', [
            'module' => $module,
            'title' => $modules[$module][0],
            'records' => $modules[$module][1],
            'columns' => $modules[$module][2],
        ]);
    }
}

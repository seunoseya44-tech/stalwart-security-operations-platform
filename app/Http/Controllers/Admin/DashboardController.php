<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ContactMessage;
use App\Models\DeploymentUpdate;
use App\Models\Guard;
use App\Models\GuardDeployment;
use App\Models\IncidentReport;
use App\Models\QuoteRequest;
use App\Models\Service;
use App\Models\Vehicle;
use App\Models\VehicleAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        abort_unless(Auth::user()?->isAdmin(), 403);

        $openQuoteStatuses = ['new', 'contacted', 'assessment scheduled', 'quotation sent'];
        $openIncidentStatuses = ['new', 'active', 'investigating'];

        return view('admin.dashboard', [
            'priorityKpis' => [
                ['label' => 'Open quote pipeline', 'value' => QuoteRequest::whereIn('status', $openQuoteStatuses)->count(), 'icon' => 'request_quote', 'tone' => 'gold'],
                ['label' => 'Open incidents', 'value' => IncidentReport::whereIn('status', $openIncidentStatuses)->count(), 'icon' => 'report_problem', 'tone' => 'danger'],
                ['label' => 'Active deployments', 'value' => GuardDeployment::where('status', 'active')->count(), 'icon' => 'groups', 'tone' => 'ok'],
                ['label' => 'New vehicle alerts', 'value' => VehicleAlert::where('status', 'new')->count(), 'icon' => 'location_searching', 'tone' => 'danger'],
            ],
            'capacityKpis' => [
                ['label' => 'Clients', 'value' => Client::count(), 'icon' => 'business'],
                ['label' => 'Total guards', 'value' => Guard::count(), 'icon' => 'badge'],
                ['label' => 'Deployed guards', 'value' => Guard::where('deployment_status', 'deployed')->count(), 'icon' => 'shield_person'],
                ['label' => 'Available guards', 'value' => Guard::where('deployment_status', 'available')->count(), 'icon' => 'verified_user'],
                ['label' => 'Tracked vehicles', 'value' => Vehicle::count(), 'icon' => 'directions_car'],
                ['label' => 'Pending enquiries', 'value' => ContactMessage::where('status', 'new')->count(), 'icon' => 'mark_email_unread'],
                ['label' => 'Pending applications', 'value' => DB::table('job_applications')->where('status', 'new')->count(), 'icon' => 'work'],
                ['label' => 'Published services', 'value' => Service::where('is_published', true)->count(), 'icon' => 'security'],
            ],
            'statusBreakdowns' => [
                'Quotes' => QuoteRequest::select('status', DB::raw('count(*) as total'))->groupBy('status')->orderByDesc('total')->get(),
                'Incidents' => IncidentReport::select('status', DB::raw('count(*) as total'))->groupBy('status')->orderByDesc('total')->get(),
                'Guards' => Guard::select('deployment_status as status', DB::raw('count(*) as total'))->groupBy('deployment_status')->orderByDesc('total')->get(),
                'Deployments' => GuardDeployment::select('status', DB::raw('count(*) as total'))->groupBy('status')->orderByDesc('total')->get(),
            ],
            'riskQueue' => [
                ['label' => 'Quotes needing follow up', 'value' => QuoteRequest::whereIn('status', ['new', 'contacted'])->count(), 'route' => route('admin.module', 'quotes')],
                ['label' => 'Unassigned quote requests', 'value' => QuoteRequest::whereNull('assigned_to')->count(), 'route' => route('admin.module', 'quotes')],
                ['label' => 'Unread contact enquiries', 'value' => ContactMessage::where('status', 'new')->count(), 'route' => route('admin.module', 'contacts')],
                ['label' => 'Active incident response', 'value' => IncidentReport::whereIn('status', $openIncidentStatuses)->count(), 'route' => route('admin.module', 'incidents')],
                ['label' => 'Expired tracking subscriptions', 'value' => Vehicle::where('subscription_status', 'expired')->count(), 'route' => route('admin.module', 'vehicles')],
                ['label' => 'Guards on leave/suspended', 'value' => Guard::whereIn('deployment_status', ['on leave', 'suspended'])->count(), 'route' => route('admin.module', 'guards')],
            ],
            'quoteRequests' => QuoteRequest::latest()->take(5)->get(),
            'messages' => ContactMessage::latest()->take(5)->get(),
            'deployments' => GuardDeployment::with('client')->latest()->take(5)->get(),
            'vehicles' => Vehicle::with('alerts')->latest()->take(5)->get(),
            'incidents' => IncidentReport::latest()->take(5)->get(),
            'clients' => Client::latest()->take(5)->get(),
            'shiftUpdates' => DeploymentUpdate::with(['deployment.client', 'securityGuard'])->latest('reported_at')->take(5)->get(),
            'auditLogs' => Auth::user()->isSuperAdmin() ? AuditLog::latest()->take(5)->get() : collect(),
        ]);
    }
}

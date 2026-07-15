<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\DeploymentUpdate;
use App\Models\Guard;
use App\Models\GuardDeployment;
use App\Models\IncidentReport;
use App\Models\VehicleAlert;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();
        abort_unless($user?->isStaff(), 403);

        $guard = $user->guard_id_number
            ? Guard::where('guard_id_number', $user->guard_id_number)->first()
            : null;

        $deployments = GuardDeployment::with('client')->latest();
        $incidents = IncidentReport::latest();
        $vehicleAlerts = VehicleAlert::with('vehicle')->latest();

        if (! $user->isAdmin()) {
            $deployments->where(function ($query) use ($user, $guard) {
                $query->whereJsonContains('assigned_guard_ids', $user->guard_id_number)
                    ->orWhere('supervisor', $user->name);

                if ($guard) {
                    $query->orWhere('supervisor', $guard->full_name);
                }
            });

            $incidents->where('guard_id', $guard?->id ?: 0);
            $vehicleAlerts->whereRaw('1 = 0');
        }

        return view('staff.dashboard', [
            'guard' => $guard,
            'deployments' => $deployments->take(6)->get(),
            'incidents' => $incidents->take(6)->get(),
            'vehicleAlerts' => $vehicleAlerts->take(6)->get(),
            'assignedClients' => $this->assignedClients($user, $guard),
            'deploymentUpdates' => $this->deploymentUpdates($user, $guard),
        ]);
    }

    private function assignedClients($user, ?Guard $guard)
    {
        if ($user->isAdmin()) {
            return collect();
        }

        return GuardDeployment::with('client')
            ->where(function ($query) use ($user, $guard) {
                $query->whereJsonContains('assigned_guard_ids', $user->guard_id_number)
                    ->orWhere('supervisor', $user->name);

                if ($guard) {
                    $query->orWhere('supervisor', $guard->full_name);
                }
            })
            ->get()
            ->pluck('client')
            ->filter()
            ->unique('id')
            ->values();
    }

    private function deploymentUpdates($user, ?Guard $guard)
    {
        $updates = DeploymentUpdate::with(['deployment.client', 'securityGuard'])->latest('reported_at');

        if (! $user->isAdmin()) {
            $updates->where('guard_id', $guard?->id ?: 0);
        }

        return $updates->take(6)->get();
    }
}

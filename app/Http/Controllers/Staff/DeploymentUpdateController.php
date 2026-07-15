<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DeploymentUpdate;
use App\Models\Guard;
use App\Models\GuardDeployment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class DeploymentUpdateController extends Controller
{
    public function store(Request $request, GuardDeployment $deployment): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user?->isStaff(), 403);

        $guard = $user->guard_id_number
            ? Guard::where('guard_id_number', $user->guard_id_number)->first()
            : null;

        abort_unless($user->isAdmin() || $this->isAssigned($deployment, $user, $guard), 403);

        $data = $request->validate([
            'type' => ['required', Rule::in(['check_in', 'check_out', 'patrol_update', 'handover'])],
            'reported_at' => ['nullable', 'date'],
            'location_note' => ['nullable', 'string', 'max:255'],
            'remarks' => ['nullable', 'string', 'max:3000'],
        ]);

        $update = DeploymentUpdate::create([
            'guard_deployment_id' => $deployment->id,
            'guard_id' => $guard?->id,
            'user_id' => $user->id,
            'type' => $data['type'],
            'reported_at' => $data['reported_at'] ?? now(),
            'location_note' => $data['location_note'] ?? null,
            'remarks' => $data['remarks'] ?? null,
            'meta' => [
                'reported_by' => $user->name,
                'guard_id_number' => $user->guard_id_number,
                'source' => 'staff_portal',
            ],
        ]);

        AuditLog::record('shift_update', 'Staff deployment update recorded.', $update, [
            'deployment' => $deployment->site_location,
            'update_type' => $update->type,
            'guard_id_number' => $user->guard_id_number,
        ], 'deployments', $request);

        return back()->with('status', 'Deployment update recorded.');
    }

    private function isAssigned(GuardDeployment $deployment, $user, ?Guard $guard): bool
    {
        $assignedGuardIds = is_array($deployment->assigned_guard_ids) ? $deployment->assigned_guard_ids : [];

        return in_array($user->guard_id_number, $assignedGuardIds, true)
            || $deployment->supervisor === $user->name
            || ($guard && $deployment->supervisor === $guard->full_name);
    }
}
